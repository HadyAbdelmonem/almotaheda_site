<?php

use App\Enums\PaymentMethod;
use App\Mail\OrderPlacedCustomerMail;
use App\Mail\OrderPlacedOwnerMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function orderMailSetup(): array
{
    $product = Product::factory()->create(['price' => 100, 'stock_quantity' => 50, 'track_stock' => true]);
    $rate = ShippingRate::firstOrCreate(['name_ar' => 'القاهرة'], ['fee' => 50, 'est_days_min' => 2, 'est_days_max' => 5, 'is_active' => true, 'sort_order' => 1]);
    $admin = User::factory()->create(['email' => 'owner@shop.test']);
    $admin->forceFill(['is_admin' => true])->save();

    return [$product, $rate];
}

it('emails the customer and the owner when an order is placed', function () {
    Mail::fake();
    [$product, $rate] = orderMailSetup();

    $order = app(OrderService::class)->create(
        ['name' => 'سارة', 'phone' => '01001234567', 'phone_alt' => null, 'email' => 'sara@example.com', 'city' => 'مدينة نصر', 'governorate' => 'القاهرة', 'address' => 'شارع 1', 'notes' => null],
        [['product_id' => $product->id, 'variant_id' => null, 'quantity' => '1']],
        null, $rate->id, PaymentMethod::Cod,
    );
    app()->terminate();

    Mail::assertSent(OrderPlacedCustomerMail::class, fn ($mail) => $mail->hasTo('sara@example.com') && $mail->order->is($order));
    Mail::assertSent(OrderPlacedOwnerMail::class, fn ($mail) => $mail->hasTo('owner@shop.test'));
});

it('skips the customer email when the order has no address', function () {
    Mail::fake();
    [$product, $rate] = orderMailSetup();

    app(OrderService::class)->create(
        ['name' => 'سارة', 'phone' => '01001234567', 'phone_alt' => null, 'email' => null, 'city' => 'مدينة نصر', 'governorate' => 'القاهرة', 'address' => 'شارع 1', 'notes' => null],
        [['product_id' => $product->id, 'variant_id' => null, 'quantity' => '1']],
        null, $rate->id, PaymentMethod::Cod,
    );
    app()->terminate();

    Mail::assertNotSent(OrderPlacedCustomerMail::class);
    Mail::assertSent(OrderPlacedOwnerMail::class);
});

it('renders both emails in Arabic with the order details', function () {
    [$product, $rate] = orderMailSetup();
    $order = app(OrderService::class)->create(
        ['name' => 'سارة', 'phone' => '01001234567', 'phone_alt' => null, 'email' => 'sara@example.com', 'city' => 'مدينة نصر', 'governorate' => 'القاهرة', 'address' => 'شارع 1', 'notes' => null],
        [['product_id' => $product->id, 'variant_id' => null, 'quantity' => '2']],
        null, $rate->id, PaymentMethod::Cod,
    );

    $customer = (new OrderPlacedCustomerMail($order))->render();
    expect($customer)->toContain('استلمنا طلبك')
        ->and($customer)->toContain($order->order_number)
        ->and($customer)->toContain($product->name)
        ->and($customer)->toContain('dir="rtl"');

    $owner = (new OrderPlacedOwnerMail($order))->render();
    expect($owner)->toContain('طلب جديد')
        ->and($owner)->toContain($order->order_number)
        ->and($owner)->toContain('01001234567');
});
