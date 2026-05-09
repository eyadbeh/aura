<?php

use App\Models\Customer;
use App\Models\Order;
use App\Repositories\CustomerRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->repository = new CustomerRepository();
});

test('getFiltered returns paginated customers', function () {
    Customer::factory()->count(20)->create();

    $result = $this->repository->getFiltered([], 10);

    expect($result)->toBeInstanceOf(\Illuminate\Contracts\Pagination\LengthAwarePaginator::class);
    expect($result->count())->toBe(10);
    expect($result->total())->toBe(20);
});

test('getFiltered searches by customer name', function () {
    Customer::factory()->create(['full_name' => 'John Doe']);
    Customer::factory()->create(['full_name' => 'Jane Smith']);
    Customer::factory()->create(['full_name' => 'Bob Johnson']);

    $result = $this->repository->getFiltered(['search' => 'Jane']);

    expect($result->total())->toBe(1);
    expect($result->first()->full_name)->toBe('Jane Smith');
});

test('getFiltered searches by partial customer name', function () {
    Customer::factory()->create(['full_name' => 'John Doe']);
    Customer::factory()->create(['full_name' => 'Johnny Walker']);
    Customer::factory()->create(['full_name' => 'Jane Smith']);

    $result = $this->repository->getFiltered(['search' => 'John']);

    expect($result->total())->toBe(2);
});

test('getFiltered searches by customer phone', function () {
    Customer::factory()->create(['phone' => '01234567890']);
    Customer::factory()->create(['phone' => '01987654321']);
    Customer::factory()->create(['phone' => '01555555555']);

    $result = $this->repository->getFiltered(['search' => '01987654321']);

    expect($result->total())->toBe(1);
    expect($result->first()->phone)->toBe('01987654321');
});

test('getFiltered searches by partial phone number', function () {
    Customer::factory()->create(['phone' => '01234567890']);
    Customer::factory()->create(['phone' => '01234999999']);
    Customer::factory()->create(['phone' => '01987654321']);

    $result = $this->repository->getFiltered(['search' => '01234']);

    expect($result->total())->toBe(2);
});

test('getFiltered includes order count', function () {
    $customer = Customer::factory()->create();
    Order::factory()->count(3)->create(['customer_id' => $customer->id]);

    $result = $this->repository->getFiltered([]);

    expect($result->first()->orders_count)->toBe(3);
});

test('findWithDetails returns customer with relationships', function () {
    $customer = Customer::factory()
        ->has(Order::factory()->count(2))
        ->create();

    $result = $this->repository->findWithDetails($customer->id);

    expect($result)->toBeInstanceOf(Customer::class);
    expect($result->orders)->toHaveCount(2);
    expect($result->orders_count)->toBe(2);
});

test('findWithDetails returns null for non-existent customer', function () {
    $result = $this->repository->findWithDetails(999);

    expect($result)->toBeNull();
});

test('findByPhone returns customer with matching phone', function () {
    $customer = Customer::factory()->create(['phone' => '01234567890']);

    $result = $this->repository->findByPhone('01234567890');

    expect($result)->toBeInstanceOf(Customer::class);
    expect($result->id)->toBe($customer->id);
});

test('findByPhone returns null when phone does not exist', function () {
    $result = $this->repository->findByPhone('01999999999');

    expect($result)->toBeNull();
});

test('create creates a new customer', function () {
    $data = [
        'full_name' => 'John Doe',
        'phone' => '01234567890',
        'city' => 'Cairo',
        'address' => '123 Main Street'
    ];

    $result = $this->repository->create($data);

    expect($result)->toBeInstanceOf(Customer::class);
    expect($result->full_name)->toBe('John Doe');
    expect($result->phone)->toBe('01234567890');
    expect($result->city)->toBe('Cairo');
    expect($result->address)->toBe('123 Main Street');
});

test('findOrCreate returns existing customer when phone exists', function () {
    $existingCustomer = Customer::factory()->create([
        'phone' => '01234567890',
        'full_name' => 'Old Name',
        'city' => 'Old City',
        'address' => 'Old Address'
    ]);

    $data = [
        'full_name' => 'New Name',
        'phone' => '01234567890',
        'city' => 'New City',
        'address' => 'New Address'
    ];

    $result = $this->repository->findOrCreate($data);

    expect($result->id)->toBe($existingCustomer->id);
    expect($result->full_name)->toBe('New Name');
    expect($result->city)->toBe('New City');
    expect($result->address)->toBe('New Address');
    expect(Customer::count())->toBe(1);
});

test('findOrCreate creates new customer when phone does not exist', function () {
    $data = [
        'full_name' => 'John Doe',
        'phone' => '01234567890',
        'city' => 'Cairo',
        'address' => '123 Main Street'
    ];

    $result = $this->repository->findOrCreate($data);

    expect($result)->toBeInstanceOf(Customer::class);
    expect($result->full_name)->toBe('John Doe');
    expect(Customer::count())->toBe(1);
});

test('getCount returns total number of customers', function () {
    Customer::factory()->count(5)->create();

    $result = $this->repository->getCount();

    expect($result)->toBe(5);
});

test('getWithOrderHistory returns customers with orders', function () {
    $customer1 = Customer::factory()->create();
    $customer2 = Customer::factory()->create();

    Order::factory()->count(2)->create(['customer_id' => $customer1->id]);
    Order::factory()->count(3)->create(['customer_id' => $customer2->id]);

    $result = $this->repository->getWithOrderHistory(10);

    expect($result)->toHaveCount(2);
    expect($result->first()->orders)->toHaveCount(3);
    expect($result->first()->orders_count)->toBe(3);
});

test('getWithOrderHistory respects limit', function () {
    Customer::factory()->count(15)->create();

    $result = $this->repository->getWithOrderHistory(10);

    expect($result)->toHaveCount(10);
});

test('getTopCustomers returns customers sorted by total spent', function () {
    $customer1 = Customer::factory()->create();
    $customer2 = Customer::factory()->create();
    $customer3 = Customer::factory()->create();

    Order::factory()->create(['customer_id' => $customer1->id, 'payment_status' => 'paid', 'total_price' => 100.00]);
    Order::factory()->create(['customer_id' => $customer2->id, 'payment_status' => 'paid', 'total_price' => 300.00]);
    Order::factory()->create(['customer_id' => $customer3->id, 'payment_status' => 'paid', 'total_price' => 200.00]);

    $result = $this->repository->getTopCustomers(10);

    expect($result)->toHaveCount(3);
    expect($result->first()->id)->toBe($customer2->id);
    expect($result->first()->total_spent)->toBe(300.00);
    expect($result->last()->id)->toBe($customer1->id);
});

test('getTopCustomers only counts paid orders', function () {
    $customer1 = Customer::factory()->create();
    $customer2 = Customer::factory()->create();

    Order::factory()->create(['customer_id' => $customer1->id, 'payment_status' => 'paid', 'total_price' => 100.00]);
    Order::factory()->create(['customer_id' => $customer1->id, 'payment_status' => 'pending', 'total_price' => 500.00]);
    Order::factory()->create(['customer_id' => $customer2->id, 'payment_status' => 'paid', 'total_price' => 200.00]);

    $result = $this->repository->getTopCustomers(10);

    expect($result->first()->id)->toBe($customer2->id);
    expect($result->first()->total_spent)->toBe(200.00);
});

test('getTopCustomers respects limit', function () {
    Customer::factory()->count(15)->create();

    $result = $this->repository->getTopCustomers(5);

    expect($result)->toHaveCount(5);
});
