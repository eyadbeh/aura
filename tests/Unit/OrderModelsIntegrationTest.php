<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('complete order flow with all relationships works correctly', function () {
    // Create a customer
    $customer = Customer::factory()->create([
        'full_name' => 'John Doe',
        'phone' => '01234567890',
        'city' => 'Cairo',
        'address' => '123 Test Street',
    ]);

    // Create a product with variant
    $category = Category::factory()->create(['name' => 'T-Shirts']);
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Premium Cotton Tee',
        'price' => 299.99,
    ]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    // Create an order
    $order = Order::factory()->create([
        'customer_id' => $customer->id,
        'subtotal' => 599.98,
        'shipping_fee' => 50.00,
        'discount_amount' => 0.00,
        'total_price' => 649.98,
        'payment_method' => 'cod',
        'payment_status' => 'pending',
        'order_status' => 'pending',
    ]);

    // Create order items
    $orderItem = OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 2,
        'price' => 299.99,
    ]);

    // Create payment
    $payment = Payment::factory()->create([
        'order_id' => $order->id,
        'method' => 'cod',
        'status' => 'pending',
    ]);

    // Verify all relationships work
    expect($order->customer->full_name)->toBe('John Doe');
    expect($order->items)->toHaveCount(1);
    expect($order->items->first()->product->name)->toBe('Premium Cotton Tee');
    expect($order->items->first()->variant->size)->toBe('M');
    expect($order->items->first()->variant->color)->toBe('Black');
    expect($order->payment->method)->toBe('cod');
    expect($order->orderNumber)->toMatch('/^ORD-\d{6}$/');

    // Verify computed attributes
    expect($orderItem->subtotal)->toBe(599.98);

    // Verify customer's orders
    expect($customer->orders)->toHaveCount(1);
    expect($customer->orders->first()->id)->toBe($order->id);
});

test('order number attribute generates correct format for different IDs', function () {
    $testCases = [
        1 => 'ORD-000001',
        10 => 'ORD-000010',
        100 => 'ORD-000100',
        1000 => 'ORD-001000',
        10000 => 'ORD-010000',
        100000 => 'ORD-100000',
    ];

    foreach ($testCases as $id => $expected) {
        $order = Order::factory()->create(['id' => $id]);
        expect($order->orderNumber)->toBe($expected);
    }
});

test('customer total spent only counts paid orders', function () {
    $customer = Customer::factory()->create();

    // Create multiple orders with different payment statuses
    Order::factory()->create([
        'customer_id' => $customer->id,
        'total_price' => 100.00,
        'payment_status' => 'paid',
    ]);

    Order::factory()->create([
        'customer_id' => $customer->id,
        'total_price' => 200.00,
        'payment_status' => 'paid',
    ]);

    Order::factory()->create([
        'customer_id' => $customer->id,
        'total_price' => 150.00,
        'payment_status' => 'pending',
    ]);

    Order::factory()->create([
        'customer_id' => $customer->id,
        'total_price' => 75.00,
        'payment_status' => 'failed',
    ]);

    // Only paid orders should be counted
    expect($customer->totalSpent())->toBe(300.00);
});

test('order item subtotal calculates correctly for various quantities and prices', function () {
    $testCases = [
        ['quantity' => 1, 'price' => 100.00, 'expected' => 100.00],
        ['quantity' => 2, 'price' => 50.50, 'expected' => 101.00],
        ['quantity' => 5, 'price' => 99.99, 'expected' => 499.95],
        ['quantity' => 10, 'price' => 25.00, 'expected' => 250.00],
    ];

    foreach ($testCases as $testCase) {
        $orderItem = OrderItem::factory()->create([
            'quantity' => $testCase['quantity'],
            'price' => $testCase['price'],
        ]);

        expect($orderItem->subtotal)->toBe($testCase['expected']);
    }
});

test('order with multiple items maintains correct relationships', function () {
    $order = Order::factory()->create();

    // Create 3 order items
    $items = OrderItem::factory()->count(3)->create([
        'order_id' => $order->id,
    ]);

    // Verify order has all items
    expect($order->items)->toHaveCount(3);

    // Verify each item belongs to the order
    foreach ($items as $item) {
        expect($item->order->id)->toBe($order->id);
    }
});

test('payment belongs to correct order', function () {
    $order1 = Order::factory()->create();
    $order2 = Order::factory()->create();

    $payment1 = Payment::factory()->create(['order_id' => $order1->id]);
    $payment2 = Payment::factory()->create(['order_id' => $order2->id]);

    expect($payment1->order->id)->toBe($order1->id);
    expect($payment2->order->id)->toBe($order2->id);
    expect($order1->payment->id)->toBe($payment1->id);
    expect($order2->payment->id)->toBe($payment2->id);
});

test('customer can have multiple orders', function () {
    $customer = Customer::factory()->create();

    // Create 5 orders for the customer
    Order::factory()->count(5)->create([
        'customer_id' => $customer->id,
    ]);

    expect($customer->orders)->toHaveCount(5);

    // Verify all orders belong to the customer
    foreach ($customer->orders as $order) {
        expect($order->customer_id)->toBe($customer->id);
    }
});

test('order decimal fields cast correctly', function () {
    $order = Order::factory()->create([
        'subtotal' => 100.50,
        'shipping_fee' => 50.00,
        'discount_amount' => 10.25,
        'total_price' => 140.25,
    ]);

    // Verify values are cast to decimal with 2 places
    expect($order->subtotal)->toBe('100.50');
    expect($order->shipping_fee)->toBe('50.00');
    expect($order->discount_amount)->toBe('10.25');
    expect($order->total_price)->toBe('140.25');
});
