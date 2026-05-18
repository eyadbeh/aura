<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Repositories\OrderRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->repository = new OrderRepository();
});

test('getFiltered returns paginated orders', function () {
    Order::factory()->count(20)->create();

    $result = $this->repository->getFiltered([], 10);

    expect($result)->toBeInstanceOf(\Illuminate\Contracts\Pagination\LengthAwarePaginator::class);
    expect($result->count())->toBe(10);
    expect($result->total())->toBe(20);
});

test('getFiltered filters by order status', function () {
    Order::factory()->count(5)->create(['order_status' => 'pending']);
    Order::factory()->count(3)->create(['order_status' => 'confirmed']);
    Order::factory()->count(2)->create(['order_status' => 'delivered']);

    $result = $this->repository->getFiltered(['order_status' => 'confirmed']);

    expect($result->total())->toBe(3);
    expect($result->first()->order_status)->toBe('confirmed');
});

test('getFiltered filters by payment status', function () {
    Order::factory()->count(4)->create(['payment_status' => 'pending']);
    Order::factory()->count(6)->create(['payment_status' => 'paid']);

    $result = $this->repository->getFiltered(['payment_status' => 'paid']);

    expect($result->total())->toBe(6);
    expect($result->first()->payment_status)->toBe('paid');
});

test('getFiltered searches by order number', function () {
    $order1 = Order::factory()->create(['id' => 123]);
    $order2 = Order::factory()->create(['id' => 456]);
    Order::factory()->count(5)->create();

    $result = $this->repository->getFiltered(['search' => 'ORD-000123']);

    expect($result->total())->toBe(1);
    expect($result->first()->id)->toBe(123);
});

test('getFiltered searches by customer phone', function () {
    $customer1 = Customer::factory()->create(['phone' => '01234567890']);
    $customer2 = Customer::factory()->create(['phone' => '01987654321']);

    Order::factory()->count(3)->create(['customer_id' => $customer1->id]);
    Order::factory()->count(2)->create(['customer_id' => $customer2->id]);

    $result = $this->repository->getFiltered(['search' => '01234567890']);

    expect($result->total())->toBe(3);
});

test('getFiltered searches by partial customer phone', function () {
    $customer1 = Customer::factory()->create(['phone' => '01234567890']);
    $customer2 = Customer::factory()->create(['phone' => '01987654321']);

    Order::factory()->count(2)->create(['customer_id' => $customer1->id]);
    Order::factory()->count(3)->create(['customer_id' => $customer2->id]);

    $result = $this->repository->getFiltered(['search' => '01987']);

    expect($result->total())->toBe(3);
});

test('findWithDetails returns order with relationships', function () {
    $order = Order::factory()
        ->has(OrderItem::factory()->count(2), 'items')
        ->has(Payment::factory())
        ->create();

    $result = $this->repository->findWithDetails($order->id);

    expect($result)->toBeInstanceOf(Order::class);
    expect($result->customer)->toBeInstanceOf(Customer::class);
    expect($result->items)->toHaveCount(2);
    expect($result->payment)->toBeInstanceOf(Payment::class);
});

test('findWithDetails returns null for non-existent order', function () {
    $result = $this->repository->findWithDetails(999);

    expect($result)->toBeNull();
});

test('findByOrderNumberAndPhone returns order when credentials match', function () {
    $customer = Customer::factory()->create(['phone' => '01234567890']);
    $order = Order::factory()->create([
        'id' => 123,
        'customer_id' => $customer->id
    ]);

    $result = $this->repository->findByOrderNumberAndPhone('ORD-000123', '01234567890');

    expect($result)->toBeInstanceOf(Order::class);
    expect($result->id)->toBe(123);
});

test('findByOrderNumberAndPhone returns null when phone does not match', function () {
    $customer = Customer::factory()->create(['phone' => '01234567890']);
    $order = Order::factory()->create([
        'id' => 123,
        'customer_id' => $customer->id
    ]);

    $result = $this->repository->findByOrderNumberAndPhone('ORD-000123', '01987654321');

    expect($result)->toBeNull();
});

test('findByOrderNumberAndPhone returns null for invalid order number', function () {
    $customer = Customer::factory()->create(['phone' => '01234567890']);

    $result = $this->repository->findByOrderNumberAndPhone('INVALID', '01234567890');

    expect($result)->toBeNull();
});

test('getRecent returns recent orders with limit', function () {
    Order::factory()->count(15)->create();

    $result = $this->repository->getRecent(10);

    expect($result)->toHaveCount(10);
    expect($result)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
});

test('getRecent orders by creation date descending', function () {
    $order1 = Order::factory()->create(['created_at' => now()->subDays(3)]);
    $order2 = Order::factory()->create(['created_at' => now()->subDays(1)]);
    $order3 = Order::factory()->create(['created_at' => now()->subDays(2)]);

    $result = $this->repository->getRecent(10);

    expect($result->first()->id)->toBe($order2->id);
    expect($result->last()->id)->toBe($order1->id);
});

test('getByCustomer returns all orders for a customer', function () {
    $customer1 = Customer::factory()->create();
    $customer2 = Customer::factory()->create();

    Order::factory()->count(3)->create(['customer_id' => $customer1->id]);
    Order::factory()->count(2)->create(['customer_id' => $customer2->id]);

    $result = $this->repository->getByCustomer($customer1->id);

    expect($result)->toHaveCount(3);
    expect($result->first()->customer_id)->toBe($customer1->id);
});

test('getTotalRevenue calculates revenue from paid orders only', function () {
    Order::factory()->create(['payment_status' => 'paid', 'total_price' => 100.00]);
    Order::factory()->create(['payment_status' => 'paid', 'total_price' => 200.00]);
    Order::factory()->create(['payment_status' => 'pending', 'total_price' => 150.00]);

    $result = $this->repository->getTotalRevenue();

    expect($result)->toBe(300.00);
});

test('getTotalRevenue returns zero when no paid orders exist', function () {
    Order::factory()->count(3)->create(['payment_status' => 'pending']);

    $result = $this->repository->getTotalRevenue();

    expect($result)->toBe(0.0);
});

test('getCount returns total number of orders', function () {
    Order::factory()->count(7)->create();

    $result = $this->repository->getCount();

    expect($result)->toBe(7);
});

test('updateStatus updates order status', function () {
    $order = Order::factory()->create(['order_status' => 'pending']);

    $result = $this->repository->updateStatus($order, 'confirmed');

    expect($result->order_status)->toBe('confirmed');
});

test('updateStatus updates payment status to paid when order is delivered with COD', function () {
    $order = Order::factory()->create([
        'order_status' => 'shipped',
        'payment_method' => 'cod',
        'payment_status' => 'pending'
    ]);

    $result = $this->repository->updateStatus($order, 'delivered');

    expect($result->order_status)->toBe('delivered');
    expect($result->payment_status)->toBe('paid');
});

test('updateStatus does not update payment status for non-COD orders', function () {
    $order = Order::factory()->create([
        'order_status' => 'shipped',
        'payment_method' => 'online',
        'payment_status' => 'pending'
    ]);

    $result = $this->repository->updateStatus($order, 'delivered');

    expect($result->order_status)->toBe('delivered');
    expect($result->payment_status)->toBe('pending');
});

test('updatePaymentStatus updates payment status', function () {
    $order = Order::factory()->create(['payment_status' => 'pending']);

    $result = $this->repository->updatePaymentStatus($order, 'paid');

    expect($result->payment_status)->toBe('paid');
});
