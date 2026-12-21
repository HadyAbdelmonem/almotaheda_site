<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementReason;
use App\Enums\StockRestorationStatus;
use App\Exceptions\OrderException;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Money;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/**
 * Order lifecycle (spec §4.7). This is the SOLE service allowed to
 * change order status and to resolve stock disposition.
 *
 * Full transactional order creation (cart -> order with stock locking
 * and coupon locking) is implemented in Phase 5B; this Phase 1B version
 * provides the enforced status-transition graph, stock-disposition
 * resolution, coupon release and sales_count rules.
 */
class OrderService
{
    /** Allowed transitions: from => [to, ...] (spec §4.7). */
    public const TRANSITIONS = [
        'new' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['delivered', 'returned', 'cancelled'],
        'delivered' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    public function __construct(
        private readonly StockService $stock,
        private readonly QuantityService $quantities,
        private readonly PricingService $pricing,
        private readonly CouponService $coupons,
        private readonly ShippingService $shipping,
        private readonly DukkanosBridgeService $bridge,
    ) {}

    /**
     * Create an order from raw cart lines in ONE transaction (spec §4,
     * Phase 5B). Lock order is deterministic: stock rows (products,
     * then variants) by ascending id, then the coupon row. Everything
     * is revalidated against the locked rows — prices, sale/tier rules,
     * quantity rules, stock, coupon and shipping — and any failure
     * aborts the whole transaction with nothing saved.
     *
     * @param  array{name: string, phone: string, phone_alt: ?string, email: ?string, city: string, address: string, notes: ?string}  $customer
     * @param  array<int, array{product_id: int, variant_id: ?int, quantity: string}>  $lines
     *
     * @throws OrderException
     */
    public function create(array $customer, array $lines, ?string $couponCode, int $shippingRateId, PaymentMethod $paymentMethod, ?int $userId = null, bool $pickup = false): Order
    {
        if ($lines === []) {
            throw new OrderException('order_error_empty_cart');
        }

        // A session can outlive the account it belongs to (an owner deletes a
        // customer who is still browsing). A stale id would violate the
        // orders.user_id foreign key and fail the whole order, so the order is
        // placed as a guest instead of showing the customer a failure.
        if ($userId !== null && ! User::query()->whereKey($userId)->exists()) {
            $userId = null;
        }

        // DukkanOS owns stock, so it accepts the sale before this order exists
        // here. The reference is the idempotency key: a retried call returns
        // the stored outcome instead of selling the unit twice. When the
        // bridge is off, checkout behaves exactly as it did before.
        $bridgeRef = null;
        $bridgeState = null;
        if ($this->bridge->enabled()) {
            // Only products whose stock DukkanOS owns take part in the bridge.
            // A site-owned product (the shop's own catalogue) never touches
            // DukkanOS: no call, no reference, nothing left to retry.
            $owned = Product::query()
                ->whereIn('id', array_values(array_unique(array_column($lines, 'product_id'))))
                ->get(['id', 'model_code', 'stock_owner'])
                ->keyBy('id');
            $bridgeLines = [];
            foreach ($lines as $line) {
                $product = $owned->get((int) $line['product_id']);
                if ($product === null || ! $product->isDukkanosStockOwned()) {
                    continue;
                }
                $sku = (string) $product->model_code;
                if ($sku !== '') {
                    $bridgeLines[] = ['sku' => $sku, 'quantity' => $line['quantity']];
                }
            }

            if ($bridgeLines === [] && $owned->isNotEmpty()) {
                // The bridge is on and the order does contain catalogue items,
                // yet none of them is owned by DukkanOS. That is a silent
                // "nothing to send" today; record it so the reason is visible
                // in the log instead of the order just sitting there.
                Log::info('dukkonos bridge: no dukkanos-owned lines on this order', [
                    'products' => $owned->map(fn ($p) => [
                        'id' => $p->id, 'sku' => (string) $p->model_code, 'stock_owner' => (string) ($p->stock_owner ?? 'site'),
                    ])->values()->all(),
                ]);
            }

            if ($bridgeLines !== []) {
                $bridgeRef = (string) Str::uuid();

                // DukkanOS accepting the sale is a bonus, never a gate. A
                // customer must be able to buy even when DukkanOS is
                // unreachable or does not know the SKU (its refusal is not the
                // shop's stock truth). A refusal is recorded as pending and
                // retried later with the same reference, which DukkanOS
                // replays instead of selling twice.
                $result = $this->bridge->sell($bridgeRef, $bridgeLines);
                if ($result['ok'] ?? false) {
                    $bridgeState = 'accepted';
                } else {
                    $bridgeState = 'pending';
                    Log::warning('dukkonos bridge: sale not accepted, order still placed', [
                        'reference' => $bridgeRef,
                        'error' => (string) ($result['error'] ?? 'unknown'),
                        'skus' => array_column($bridgeLines, 'sku'),
                    ]);
                }
            }
        }

        try {
            $created = DB::transaction(function () use ($customer, $lines, $couponCode, $shippingRateId, $paymentMethod, $userId, $bridgeRef, $bridgeState, $pickup) {
            // 1) Lock stock rows first, in ascending id order.
            $productIds = array_values(array_unique(array_column($lines, 'product_id')));
            sort($productIds);
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->with(['priceTiers'])
                ->get()
                ->keyBy('id');

            $variantIds = array_values(array_filter(array_column($lines, 'variant_id')));
            sort($variantIds);
            $variants = $variantIds === [] ? collect() : ProductVariant::query()
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 2) Revalidate every line against the locked rows.
            $prepared = [];
            $subtotal = '0.00';
            foreach ($lines as $line) {
                $product = $products->get($line['product_id']);
                if ($product === null || ! $product->is_active) {
                    throw new OrderException('order_error_unavailable', $product?->name);
                }

                $variant = null;
                if ($line['variant_id'] !== null) {
                    $variant = $variants->get($line['variant_id']);
                    if ($variant === null || ! $variant->is_active || (int) $variant->product_id !== (int) $product->id) {
                        throw new OrderException('order_error_unavailable', $product->name);
                    }
                } elseif ($product->has_variants) {
                    throw new OrderException('order_error_unavailable', $product->name);
                }

                try {
                    $quantity = $this->quantities->validate(
                        (string) $line['quantity'],
                        (string) $product->min_order_quantity,
                        (string) $product->quantity_step,
                        $product->max_order_quantity !== null ? (string) $product->max_order_quantity : null,
                    );
                } catch (InvalidArgumentException) {
                    throw new OrderException('order_error_quantity', $product->name);
                }

                if ($product->track_stock) {
                    $available = $this->stock->available($product, $variant);
                    if ($this->quantities->compare($available, $quantity) < 0) {
                        throw new OrderException('order_error_stock', $product->name);
                    }
                }

                $pricing = $this->pricing->unitPrice($product, $variant, $quantity);
                $lineTotal = $this->pricing->lineTotal($pricing['unit_price'], $quantity);
                $subtotal = Money::add($subtotal, $lineTotal);

                $prepared[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'quantity' => $quantity,
                    'unit_price' => $pricing['unit_price'],
                    'line_total' => $lineTotal,
                ];
            }

            // 3) Lock the coupon row AFTER the stock rows (spec §4.3).
            $coupon = null;
            $discount = '0.00';
            if ($couponCode !== null && trim($couponCode) !== '') {
                $coupon = Coupon::query()
                    ->where('code', $this->coupons->normalizeCode($couponCode))
                    ->lockForUpdate()
                    ->first();
                $error = $this->coupons->validate($coupon, $subtotal);
                if ($error !== null) {
                    throw new OrderException('coupon_'.$error);
                }
                $discount = $this->coupons->discount($coupon, $subtotal);
            }

            // 4) Shipping from the active rate; free-shipping rule §4.4.
            // Collecting from the branch ships nothing: no rate, no fee, and
            // the branch address is what the order carries.
            if ($pickup) {
                $rate = null;
                $shippingFee = '0.00';
                $governorate = (string) (setting('address') ?: 'التجمع الخامس، القاهرة');
                $city = $governorate;
                $address = 'استلام من الفرع — '.$governorate;
            } else {
                $rate = $this->shipping->rateFor($shippingRateId);
                if ($rate === null) {
                    throw new OrderException('order_error_governorate');
                }
                $shippingFee = $this->shipping->fee($rate, $subtotal, $discount, $coupon) ?? '0.00';
                $governorate = $rate->name_ar;
                $city = $customer['city'];
                $address = $customer['address'];
            }
            $total = Money::add(Money::sub($subtotal, $discount), $shippingFee);

            // 5) Create the order; the model hook assigns the order
            // number after insert, inside this same transaction.
            $order = Order::create([
                'user_id' => $userId,
                'customer_name' => $customer['name'],
                'phone' => $customer['phone'],
                'phone_alt' => $customer['phone_alt'] ?? null,
                'email' => $customer['email'] ?? null,
                'governorate' => $governorate,
                'city' => $city,
                'address' => $address,
                'notes' => $customer['notes'] ?? null,
                'payment_method' => $paymentMethod,
                'payment_status' => PaymentStatus::Pending,
                'status' => OrderStatus::New,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'coupon_code' => $coupon?->code,
                'stock_restoration_status' => StockRestorationStatus::NotRequired,
                'placed_at' => now(),
            ]);

            if ($bridgeRef !== null) {
                $order->forceFill(['bridge_ref' => $bridgeRef, 'bridge_state' => $bridgeState])->saveQuietly();
            }

            // 6) Immutable item snapshots + stock deduction + movements.
            foreach ($prepared as $line) {
                $product = $line['product'];
                $variant = $line['variant'];
                $order->items()->create([
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'name' => $product->name,
                    'variant_name' => $variant?->name,
                    'sku' => $variant?->sku ?? $product->model_code,
                    'unit_code' => $product->unit_code,
                    'unit_label_ar' => unit_label($product->unit_code),
                    'unit_price' => $line['unit_price'],
                    'cost_price' => (string) ($variant?->cost_price ?? $product->cost_price ?? 0),
                    'quantity' => $this->quantities->toStorage($line['quantity']),
                    'line_total' => $line['line_total'],
                ]);
                $this->stock->deduct($product, $variant, $line['quantity'], $order);
            }

            // 7) Coupon use is counted exactly once, in this transaction.
            if ($coupon !== null) {
                $coupon->increment('used_count');
            }

            // 8) First status history row. sales_count is NOT touched
            // here — it moves only on delivery (spec §4.7).
            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => OrderStatus::New,
                'changed_by' => $userId,
                'note' => null,
            ]);

            return $order->refresh();
            });
        } catch (\Throwable $e) {
            if ($bridgeRef !== null) {
                $this->bridge->release($bridgeRef);
            }

            throw $e;
        }

        $this->notifyAdminsOfNewOrder($created);
        $this->sendOrderEmails($created);

        return $created;
    }

    /**
     * Retry the DukkanOS sales that were not accepted when the order was
     * placed. Runs from the same after-response hook as the pulls, so a
     * shopper never waits for it. The reference never changes, so a retry of a
     * sale DukkanOS already posted is replayed rather than sold twice.
     *
     * @return array{checked: int, accepted: int, still_pending: int}
     */
    /**
     * Retry one order's sale. Used by the admin action so a stuck order can be
     * re-sent without waiting for the next sweep.
     *
     * @return array{ok: bool, error?: string}
     */
    public function retryBridgeSale(Order $order): array
    {
        if (! $this->bridge->enabled() || ! $order->bridge_ref) {
            return ['ok' => false, 'error' => 'not_applicable'];
        }

        $lines = [];
        $items = $order->items()->get(['product_id', 'sku', 'quantity']);
        $owner = Product::query()
            ->whereIn('id', $items->pluck('product_id')->filter()->all())
            ->pluck('stock_owner', 'id');
        foreach ($items as $item) {
            $sku = (string) ($item->sku ?? '');
            if ($sku === '' || (string) ($owner[$item->product_id] ?? 'site') !== 'dukkonos') {
                continue;
            }
            $lines[] = ['sku' => $sku, 'quantity' => (string) $item->quantity];
        }

        if ($lines === []) {
            return ['ok' => false, 'error' => 'no_dukkonos_lines'];
        }

        $result = $this->bridge->sell((string) $order->bridge_ref, $lines);

        if ($result['ok'] ?? false) {
            $order->forceFill(['bridge_state' => 'accepted'])->saveQuietly();
        } else {
            $order->forceFill(['bridge_state' => 'pending'])->saveQuietly();
        }

        return $result;
    }

    public function retryPendingBridgeSales(int $limit = 5): array
    {
        $summary = ['checked' => 0, 'accepted' => 0, 'still_pending' => 0];

        if (! $this->bridge->enabled()) {
            return $summary;
        }

        $orders = Order::query()
            ->where('bridge_state', 'pending')
            ->whereNotNull('bridge_ref')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($orders as $order) {
            $lines = [];
            $items = $order->items()->get(['product_id', 'sku', 'quantity']);
            $owner = Product::query()
                ->whereIn('id', $items->pluck('product_id')->filter()->all())
                ->pluck('stock_owner', 'id');
            foreach ($items as $item) {
                $sku = (string) ($item->sku ?? '');
                if ($sku === '' || (string) ($owner[$item->product_id] ?? 'site') !== 'dukkonos') {
                    continue;
                }
                $lines[] = ['sku' => $sku, 'quantity' => (string) $item->quantity];
            }

            $summary['checked']++;

            if ($lines === []) {
                continue;
            }

            $result = $this->bridge->sell((string) $order->bridge_ref, $lines);

            if ($result['ok'] ?? false) {
                $order->forceFill(['bridge_state' => 'accepted'])->saveQuietly();
                $summary['accepted']++;

                continue;
            }

            $summary['still_pending']++;

            // Bridge down: stop instead of making the next order pay for
            // another timeout on a shared host. The next pass tries again.
            if (($result['error'] ?? '') === 'unreachable') {
                break;
            }
        }

        return $summary;
    }

    /**
     * Order emails: a confirmation to the customer and a new-order alert to
     * the owner. Sent after the response is flushed so a slow or failing mail
     * server can never delay or break checkout, and every failure is logged
     * instead of surfacing to the shopper.
     */
    private function sendOrderEmails(Order $order): void
    {
        $ownerEmails = User::query()->where('is_admin', true)->pluck('email')->filter()->all();

        dispatch(function () use ($order, $ownerEmails): void {
            try {
                if (filled($order->email)) {
                    Mail::to($order->email)->send(new \App\Mail\OrderPlacedCustomerMail($order));
                }
            } catch (\Throwable $e) {
                Log::error('order customer mail failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
            }

            foreach ($ownerEmails as $address) {
                try {
                    Mail::to($address)->send(new \App\Mail\OrderPlacedOwnerMail($order));
                } catch (\Throwable $e) {
                    Log::error('order owner mail failed', ['order' => $order->order_number, 'to' => $address, 'error' => $e->getMessage()]);
                }
            }
        })->afterResponse();
    }

    /**
     * Filament database notification to every admin on a new order
     * (spec §7, Phase 6). Best-effort: a notification failure must
     * never fail checkout, and mail is not sent from here.
     */
    private function notifyAdminsOfNewOrder(Order $order): void
    {
        try {
            $admins = User::query()->where('is_admin', true)->get();
            foreach ($admins as $admin) {
                Notification::make()
                    ->title('طلب جديد '.$order->order_number)
                    ->body('طلب جديد بقيمة '.number_format((float) $order->total, 2, '.', ',').' ج.م من '.$order->customer_name)
                    ->icon('heroicon-o-shopping-bag')
                    ->sendToDatabase($admin);
            }
        } catch (\Throwable) {
            // Intentionally ignored: notifications are best-effort.
        }
    }

    /**
     * Manually mark a BANK-TRANSFER order as paid, only after the
     * admin independently verified the receipt (spec §4.8). COD is
     * paid only on delivery and card only via verified callback —
     * both are rejected here. Requires an audit note; the decision is
     * written into the status history in the same transaction.
     */
    public function markBankTransferPaid(Order $order, User $actor, string $note): Order
    {
        if (trim($note) === '') {
            throw new InvalidArgumentException('An audit note is required to mark a bank transfer as paid.');
        }

        return DB::transaction(function () use ($order, $actor, $note) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->payment_method !== PaymentMethod::BankTransfer) {
                throw new InvalidArgumentException('Only bank-transfer orders can be marked paid manually.');
            }
            if ($locked->payment_status === PaymentStatus::Paid) {
                return $locked; // Idempotent no-op.
            }
            if (in_array($locked->status, [OrderStatus::Cancelled, OrderStatus::Returned], true)) {
                throw new InvalidArgumentException('A cancelled or returned order cannot be marked paid.');
            }

            $locked->payment_status = PaymentStatus::Paid;
            $locked->payment_verified_at = now();
            $locked->save();

            $locked->statusHistories()->create([
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'changed_by' => $actor->id,
                'note' => 'bank_transfer_marked_paid: '.$note,
            ]);

            return $locked->refresh();
        });
    }

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        return in_array($to->value, self::TRANSITIONS[$from->value] ?? [], true);
    }

    /**
     * Change the order status, enforcing the transition graph and all
     * stock / coupon / sales_count side effects, in one transaction.
     */
    public function changeStatus(Order $order, OrderStatus $to, ?User $actor = null, ?string $note = null): Order
    {
        $from = $order->status;
        if (! $this->canTransition($from, $to)) {
            throw new InvalidArgumentException("Transition {$from->value} -> {$to->value} is not allowed.");
        }

        $updated = DB::transaction(function () use ($order, $from, $to, $actor, $note) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== $from) {
                throw new InvalidArgumentException('Order status changed concurrently.');
            }

            if ($to === OrderStatus::Cancelled) {
                $this->handleCancellation($locked, $from);
            }

            if ($to === OrderStatus::Returned) {
                $locked->stock_restoration_status = StockRestorationStatus::PendingInspection;
                $this->reverseSalesCountOnce($locked);
                if ($locked->payment_status === PaymentStatus::Paid) {
                    $locked->payment_reconciliation_required = true;
                }
            }

            if ($to === OrderStatus::Delivered) {
                if ($locked->payment_method->value === 'cod') {
                    $locked->payment_status = PaymentStatus::Paid;
                }
                $this->incrementSalesCountOnce($locked);
            }

            $locked->status = $to;
            $locked->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => $actor?->id,
                'note' => $note,
            ]);

            return $locked->refresh();
        });

        // A cancelled order must not leave a posted sale in DukkanOS: its
        // invoice is cancelled there and the units go back on its warehouse,
        // so the shop's stock and DukkanOS's never drift apart. Only an order
        // that actually posted a sale has anything to release, and the
        // reference makes a repeated call harmless.
        if ($to === OrderStatus::Cancelled) {
            $this->releaseBridgeSale($updated);
        }

        // The shopper hears about shipping and delivery. Best-effort and after
        // the response is flushed: nothing here can fail or delay the change.
        $this->sendStatusCustomerEmail($updated, $to);

        return $updated;
    }

    /**
     * Customer email for the four statuses the shopper needs to hear about:
     * shipped (with the courier and tracking number when they are filled in),
     * delivered, cancelled (with a refund line when money was already sent)
     * and returned. Sent after the response is flushed, only when the order
     * carries a customer email, and only the first time the order reaches
     * that status, so a status set back and forth never mails twice. Every
     * failure is logged; the status change is already committed by then and
     * is never affected.
     */
    private function sendStatusCustomerEmail(Order $order, OrderStatus $to): void
    {
        try {
            if (! in_array($to, [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Returned], true)) {
                return;
            }

            if (! filled($order->email)) {
                return;
            }

            // The history row for this change is written inside the status
            // transaction; a second row for the same state means the order has
            // been in that state before and the customer was already told.
            if ($order->statusHistories()->where('to_status', $to->value)->count() > 1) {
                $this->mailLog()->info('skipped: customer already told for this state', [
                    'order' => $order->order_number,
                    'status' => $to->value,
                ]);

                return;
            }

            $mailable = match ($to) {
                OrderStatus::Shipped => new \App\Mail\OrderShippedCustomerMail($order),
                OrderStatus::Delivered => new \App\Mail\OrderDeliveredCustomerMail($order),
                OrderStatus::Cancelled => new \App\Mail\OrderCancelledCustomerMail($order),
                OrderStatus::Returned => new \App\Mail\OrderReturnedCustomerMail($order),
            };

            dispatch(function () use ($order, $mailable, $to): void {
                try {
                    Mail::to($order->email)->send($mailable);
                    $this->mailLog()->info('sent', [
                        'order' => $order->order_number,
                        'status' => $to->value,
                        'to' => $order->email,
                        'subject' => $mailable->envelope()->subject,
                    ]);
                } catch (\Throwable $e) {
                    $this->mailLog()->error('failed', [
                        'order' => $order->order_number,
                        'status' => $to->value,
                        'to' => $order->email,
                        'error' => $e->getMessage(),
                    ]);
                    Log::error('order status mail failed', [
                        'order' => $order->order_number,
                        'status' => $to->value,
                        'error' => $e->getMessage(),
                    ]);
                }
            })->afterResponse();
        } catch (\Throwable $e) {
            Log::error('order status mail not scheduled', [
                'order' => $order->order_number,
                'status' => $to->value,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Dedicated record of the customer order mail (logs/order-mail.log), so
     * the shop can answer "was the customer told?" without a shell. The
     * application log only keeps warnings and above.
     */
    private function mailLog(): \Psr\Log\LoggerInterface
    {
        return Log::build([
            'driver' => 'single',
            'path' => storage_path('logs/order-mail.log'),
            'level' => 'debug',
        ]);
    }

    /**
     * Tell DukkanOS that a cancelled order's sale is off.
     *
     * Runs outside the order transaction. A refusal is kept as
     * `release_pending` and retried by bridge:retry-sales, so a DukkanOS
     * outage at cancellation time does not silently leave a posted invoice.
     */
    private function releaseBridgeSale(Order $order): void
    {
        if (! $this->bridge->enabled()
            || $order->bridge_ref === null
            || $order->bridge_state !== 'accepted') {
            return;
        }

        try {
            $result = $this->bridge->release((string) $order->bridge_ref);
        } catch (\Throwable $e) {
            $result = ['ok' => false, 'error' => $e->getMessage()];
        }

        if ($result['ok'] ?? false) {
            $order->forceFill(['bridge_state' => 'released'])->saveQuietly();

            return;
        }

        $order->forceFill(['bridge_state' => 'release_pending'])->saveQuietly();
        Log::warning('dukkonos bridge: release on cancellation not accepted', [
            'reference' => (string) $order->bridge_ref,
            'error' => (string) ($result['error'] ?? 'unknown'),
        ]);
    }

    /**
     * Retry the releases a cancellation could not deliver.
     */
    public function retryPendingBridgeReleases(int $limit = 5): array
    {
        $summary = ['checked' => 0, 'released' => 0, 'still_pending' => 0];

        if (! $this->bridge->enabled()) {
            return $summary;
        }

        $orders = Order::query()
            ->where('bridge_state', 'release_pending')
            ->whereNotNull('bridge_ref')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($orders as $order) {
            $summary['checked']++;
            $result = $this->bridge->release((string) $order->bridge_ref);

            if ($result['ok'] ?? false) {
                $order->forceFill(['bridge_state' => 'released'])->saveQuietly();
                $summary['released']++;

                continue;
            }

            $summary['still_pending']++;

            if (($result['error'] ?? '') === 'unreachable') {
                break;
            }
        }

        return $summary;
    }

    /**
     * Resolve a pending stock disposition after physical receipt and
     * inspection (spec §4.6). Idempotent: only runs from
     * pending_inspection, requires an admin note and the acting user.
     */
    public function resolveStockDisposition(Order $order, StockRestorationStatus $decision, User $actor, string $note): Order
    {
        if (! in_array($decision, [StockRestorationStatus::Restored, StockRestorationStatus::WrittenOff], true)) {
            throw new InvalidArgumentException('Disposition must be restored or written_off.');
        }
        if (trim($note) === '') {
            throw new InvalidArgumentException('A disposition note is required.');
        }

        return DB::transaction(function () use ($order, $decision, $actor, $note) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->stock_restoration_status !== StockRestorationStatus::PendingInspection) {
                return $locked; // Idempotent no-op.
            }

            if ($decision === StockRestorationStatus::Restored) {
                foreach ($locked->items as $item) {
                    if ($item->product !== null && $item->product->track_stock) {
                        $this->stock->restore($item->product, $item->variant, (string) $item->quantity, $locked, StockMovementReason::OrderReturned);
                    }
                }
                $locked->stock_restored_at = now();
            }

            $locked->stock_restoration_status = $decision;
            $locked->stock_disposition_note = $note;
            $locked->stock_disposition_by = $actor->id;
            $locked->save();

            return $locked->refresh();
        });
    }

    /**
     * Cancelling restores this site's stock and releases the coupon. The
     * DukkanOS side is told separately, after the transaction commits (see
     * changeStatus): a bridge call must not hold row locks.
     *
     * Observed on a test order, 20 Dec 2026: release answers
     * {"ok":true,"released":true,"invoice_cancelled":true} and the DukkanOS
     * invoice for that reference turns cancelled, with the units back on its
     * warehouse. Same reference twice is a no-op ("already_released").
     */
    private function handleCancellation(Order $order, OrderStatus $from): void
    {
        $beforeShipping = in_array($from, [OrderStatus::New, OrderStatus::Confirmed, OrderStatus::Processing], true);

        if ($beforeShipping && $order->stock_restoration_status !== StockRestorationStatus::Restored) {
            foreach ($order->items as $item) {
                if ($item->product !== null && $item->product->track_stock) {
                    $this->stock->restore($item->product, $item->variant, (string) $item->quantity, $order);
                }
            }
            $order->stock_restoration_status = StockRestorationStatus::Restored;
            $order->stock_restored_at = now();
        } elseif (! $beforeShipping) {
            $order->stock_restoration_status = StockRestorationStatus::PendingInspection;
        }

        // Release the coupon use exactly once (cancellations only, not returns).
        if ($order->coupon_code !== null && $order->coupon_released_at === null) {
            $coupon = Coupon::query()
                ->where('code', $order->coupon_code)
                ->lockForUpdate()
                ->first();
            if ($coupon !== null && $coupon->used_count > 0) {
                $coupon->decrement('used_count');
            }
            $order->coupon_released_at = now();
        }

        if ($order->payment_status === PaymentStatus::Paid) {
            $order->payment_reconciliation_required = true;
        }
    }

    private function incrementSalesCountOnce(Order $order): void
    {
        // Guarded by the status graph: delivered is reachable only once
        // from shipped, and sales_reversed_at tracks returns.
        $quantities = app(QuantityService::class);
        foreach ($order->items as $item) {
            if ($item->product !== null) {
                $item->product->update([
                    'sales_count' => $quantities->add((string) $item->product->sales_count, (string) $item->quantity),
                ]);
            }
        }
    }

    private function reverseSalesCountOnce(Order $order): void
    {
        if ($order->sales_reversed_at !== null) {
            return;
        }
        foreach ($order->items as $item) {
            if ($item->product !== null) {
                $current = (string) $item->product->sales_count;
                // Never below zero: floor before subtracting (QuantityService
                // rejects negative operands).
                $new = app(QuantityService::class)->compare($current, (string) $item->quantity) < 0
                    ? '0'
                    : app(QuantityService::class)->sub($current, (string) $item->quantity);
                $item->product->update(['sales_count' => $new]);
            }
        }
        $order->sales_reversed_at = now();
    }
}
