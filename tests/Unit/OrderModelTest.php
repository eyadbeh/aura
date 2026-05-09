<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('order has correct fillable attributes', function () {
    $fillable = [
        'customer_id',
        'subtotal',
        'shipping_fee',
        'discount_amount',
        'total_price',
        'payment_method',
        'payment_status',
        'order_status',
        'notes',
    ];

    $order = new Order();

    expect($order->getFillable())->toBe($fillable);
});

test('order has correct casts', function () {
    $order = new Order();
    $casts = $order->getCasts();

    expect($casts)->toHaveKey('subtotal');
    expect($casts)->toHaveKey('shipping_fee');
    expect($casts)->toHaveKey('discount_amount');
    expect($casts)->toHaveKey('total_price');
    expect($casts)->toHaveKey('created_at');

    expect($casts['subtotal'])->toBe('decimal:2');
    expect($casts['shipping_fee'])->toBe('decimal:2');
    expect($casts['discount_amount'])->toBe('decimal:2');
    expect($casts['total_price'])->toBe('decimal:2');
    expect($casts['created_at'])->toBe('datetime');
});

test('order has customer relationship', function () {
    $order = Order::factory()->create();

    expect($order->customer())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class);
    expect($order->customer)->toBeInstanceOf(Customer::class);
});

test('order has items relationship', function () {
    $order = Order::factory()->create();

    expect($order->items())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class);
});

test('order has payment relationship', function () {
    $order = Order::factory()->create();

    expect($order->payment())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\HasOne::class);
});

test('order generates order number correctly', function () {
    $order = Order::factory()->create(['id' => 1]);
    expect($order->orderNumber)->toBe('ORD-000001');

    $order2 = Order::factory()->create(['id' => 123]);
    expect($order2->orderNumber)->toBe('ORD-000123');

    $order3 = Order::factory()->create(['id' => 999999]);
    expect($order3->orderNumber)->toBe('ORD-999999');
});

test('order has timestamps disabled', function () {
    $order = new Order();

    expect($order->timestamps)->toBeFalse();
});
