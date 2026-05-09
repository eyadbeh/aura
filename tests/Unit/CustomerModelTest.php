<?php

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('customer has correct fillable attributes', function () {
    $fillable = ['full_name', 'phone', 'city', 'address'];

    $customer = new Customer();

    expect($customer->getFillable())->toBe($fillable);
});

test('customer has correct casts', function () {
    $customer = new Customer();

    expect($customer->getCasts())->toHaveKey('created_at');
    expect($customer->getCasts()['created_at'])->toBe('datetime');
});

test('customer has orders relationship', function () {
    $customer = Customer::factory()->create();

    expect($customer->orders())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class);
});

test('customer calculates total spent correctly', function () {
    $customer = Customer::factory()->create();

    // Create paid orders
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

    // Create pending order (should not be counted)
    Order::factory()->create([
        'customer_id' => $customer->id,
        'total_price' => 50.00,
        'payment_status' => 'pending',
    ]);

    expect($customer->totalSpent())->toBe(300.00);
});

test('customer has timestamps disabled', function () {
    $customer = new Customer();

    expect($customer->timestamps)->toBeFalse();
});
