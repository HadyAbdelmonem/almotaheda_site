<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function receiptOrder(?User $owner = null, string $email = 'buyer@example.com'): Order
{
    $product = Product::factory()->create(['price' => 100, 'stock_quantity' => 50, 'track_stock' => true]);
    $rate = ShippingRate::firstOrCreate(['name_ar' => 'القاهرة'], ['fee' => 50, 'est_days_min' => 2, 'est_days_max' => 5, 'is_active' => true, 'sort_order' => 1]);

    return app(OrderService::class)->create(
        ['name' => 'سارة', 'phone' => '01001234567', 'phone_alt' => null, 'email' => $email, 'city' => 'مدينة نصر', 'governorate' => 'القاهرة', 'address' => 'شارع 1', 'notes' => null],
        [['product_id' => $product->id, 'variant_id' => null, 'quantity' => '1']],
        null, $rate->id, PaymentMethod::Cod, $owner?->getKey(),
    );
}

it('lets a customer open the receipt for their own order', function () {
    $customer = User::factory()->create();
    $order = receiptOrder($customer);

    $this->actingAs($customer)
        ->get(route('orders.invoice', $order))
        ->assertOk()
        ->assertSee($order->order_number);
});

it('refuses a receipt that belongs to someone else', function () {
    $order = receiptOrder(User::factory()->create());
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('orders.invoice', $order))->assertForbidden();
    $this->get(route('orders.invoice', $order))->assertForbidden();
});

it('lets the guest session that placed the order open its receipt', function () {
    $order = receiptOrder(null);

    $this->withSession(['order.success.'.$order->order_number => true])
        ->get(route('orders.invoice', $order))
        ->assertOk();
});

it('still lets an admin open any receipt', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    $order = receiptOrder(User::factory()->create());

    $this->actingAs($admin)->get(route('orders.invoice', $order))->assertOk();
});

it('shows the receipt link on the order success page', function () {
    $order = receiptOrder(null);

    $this->withSession(['order.success.'.$order->order_number => true])
        ->get(route('order.success', $order->order_number))
        ->assertOk()
        ->assertSee(route('orders.invoice', $order), false);
});
