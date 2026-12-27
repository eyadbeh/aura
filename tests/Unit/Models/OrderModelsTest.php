<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('customer model has correct fillable attributes', function () {
    $customer = new Customer();

    expect($customer->getFillable())->toBe([
        'full_name',
        'phone',
        'city',
        'address',
    ]);
});

test('customer model has correct casts', function () {
    $customer = new Customer();
    $casts = $customer->getCasts();

    expect($casts)->toHaveKey('created_at');
    expect($casts['created_at'])->toBe('datetime');
});

test('customer has orders relationship', function () {
    $customer = Customer::factory()->create();

    expect($customer->orders())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class);
});

test('customer total spent calculates correctly', function () {
    $customer = Customer::factory()->create();

    // Create paid order
    Order::factory()->create([
        'customer_id' => $customer->id,
        'total_price' => 500.00,
        'payment_status' => 'paid',
    ]);

    // Create pending order (should not be counted)
    Order::factory()->create([
        'customer_id' => $customer->id,
        'total_price' => 300.00,
        'payment_status' => 'pending',
    ]);

    expect($customer->totalSpent())->toBe(500.00);
});

test('order model has correct fillable attributes', function () {
    $order = new Order();

    expect($order->getFillable())->toBe([
        'customer_id',
        'subtotal',
        'shipping_fee',
        'discount_amount',
        'total_price',
        'payment_method',
        'payment_status',
        'order_status',
        'notes',
    ]);
});

test('order model has correct casts', function () {
    $order = new Order();
    $casts = $order->getCasts();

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

test('order number attribute formats correctly', function () {
    $order = Order::factory()->create(['id' => 1]);
    expect($order->orderNumber)->toBe('ORD-000001');

    $order2 = Order::factory()->create(['id' => 123]);
    expect($order2->orderNumber)->toBe('ORD-000123');

    $order3 = Order::factory()->create(['id' => 999999]);
    expect($order3->orderNumber)->toBe('ORD-999999');
});

test('order item model has correct fillable attributes', function () {
    $orderItem = new OrderItem();

    expect($orderItem->getFillable())->toBe([
        'order_id',
        'product_id',
        'variant_id',
        'quantity',
        'price',
    ]);
});

test('order item model has correct casts', function () {
    $orderItem = new OrderItem();
    $casts = $orderItem->getCasts();

    expect($casts['quantity'])->toBe('integer');
    expect($casts['price'])->toBe('decimal:2');
});

test('order item has order relationship', function () {
    $orderItem = OrderItem::factory()->create();

    expect($orderItem->order())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class);
    expect($orderItem->order)->toBeInstanceOf(Order::class);
});

test('order item has product relationship', function () {
    $orderItem = OrderItem::factory()->create();

    expect($orderItem->product())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class);
    expect($orderItem->product)->toBeInstanceOf(Product::class);
});

test('order item has variant relationship', function () {
    $orderItem = OrderItem::factory()->create();

    expect($orderItem->variant())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class);
    expect($orderItem->variant)->toBeInstanceOf(ProductVariant::class);
});

test('order item subtotal calculates correctly', function () {
    $orderItem = OrderItem::factory()->create([
        'quantity' => 3,
        'price' => 299.99,
    ]);

    expect($orderItem->subtotal)->toBe(899.97);
});

test('payment model has correct fillable attributes', function () {
    $payment = new Payment();

    expect($payment->getFillable())->toBe([
        'order_id',
        'method',
        'transaction_id',
        'gateway_order_id',
        'payment_proof',
        'status',
    ]);
});

test('payment model has correct casts', function () {
    $payment = new Payment();
    $casts = $payment->getCasts();

    expect($casts['created_at'])->toBe('datetime');
});

test('payment has order relationship', function () {
    $payment = Payment::factory()->create();

    expect($payment->order())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class);
    expect($payment->order)->toBeInstanceOf(Order::class);
});
