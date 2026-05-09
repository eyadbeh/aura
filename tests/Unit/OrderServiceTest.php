<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use App\Services\ShippingService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->orderRepository = new OrderRepository();
    $this->stockService = app(StockService::class);
    $this->shippingService = new ShippingService();
    $this->orderService = new OrderService(
        $this->orderRepository,
        $this->stockService,
        $this->shippingService
    );

    // Create test customer
    $this->customer = Customer::create([
        'full_name' => 'John Doe',
        'phone' => '01234567890',
        'city' => 'Cairo',
        'address' => '123 Test Street, Test District',
    ]);

    // Create test product
    $this->product = Product::create([
        'name' => 'Premium Tee',
        'slug' => 'premium-tee',
        'description' => 'A premium t-shirt',
        'material' => 'Cotton',
        'price' => 299.99,
        'is_featured' => false,
    ]);

    $this->variant = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    // Sample cart items
    $this->cartItems = collect([
        [
            'variant_id' => $this->variant->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'price' => 299.99,
            'product_name' => 'Premium Tee',
            'size' => 'M',
            'color' => 'Black',
        ],
    ]);

    // Sample totals
    $this->totals = [
        'subtotal' => 599.98,
        'shipping_fee' => 50.00,
        'discount_amount' => 0.00,
        'total_price' => 649.98,
        'payment_method' => 'cod',
        'notes' => 'Test order',
    ];
});

// create method tests
test('create creates order with correct data', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    expect($order)->toBeInstanceOf(Order::class)
        ->and($order->customer_id)->toBe($this->customer->id)
        ->and($order->subtotal)->toBe('599.98')
        ->and($order->shipping_fee)->toBe('50.00')
        ->and($order->discount_amount)->toBe('0.00')
        ->and($order->total_price)->toBe('649.98')
        ->and($order->payment_method)->toBe('cod')
        ->and($order->payment_status)->toBe('pending')
        ->and($order->order_status)->toBe('pending')
        ->and($order->notes)->toBe('Test order');
});

test('create creates order items correctly', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    expect($order->items)->toHaveCount(1);

    $orderItem = $order->items->first();
    expect($orderItem->product_id)->toBe($this->product->id)
        ->and($orderItem->variant_id)->toBe($this->variant->id)
        ->and($orderItem->quantity)->toBe(2)
        ->and($orderItem->price)->toBe('299.99');
});

test('create creates multiple order items for multiple cart items', function () {
    $variant2 = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $cartItems = collect([
        [
            'variant_id' => $this->variant->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'price' => 299.99,
            'product_name' => 'Premium Tee',
            'size' => 'M',
            'color' => 'Black',
        ],
        [
            'variant_id' => $variant2->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'price' => 299.99,
            'product_name' => 'Premium Tee',
            'size' => 'L',
            'color' => 'White',
        ],
    ]);

    $order = $this->orderService->create($this->customer, $cartItems, $this->totals);

    expect($order->items)->toHaveCount(2);
});

test('create sets payment_status to pending', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    expect($order->payment_status)->toBe('pending');
});

test('create sets order_status to pending', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    expect($order->order_status)->toBe('pending');
});

test('create handles online payment method', function () {
    $totals = $this->totals;
    $totals['payment_method'] = 'online';

    $order = $this->orderService->create($this->customer, $this->cartItems, $totals);

    expect($order->payment_method)->toBe('online');
});

test('create handles zero discount amount', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    expect($order->discount_amount)->toBe('0.00');
});

test('create handles non-zero discount amount', function () {
    $totals = $this->totals;
    $totals['discount_amount'] = 59.99;
    $totals['total_price'] = 590.00;

    $order = $this->orderService->create($this->customer, $this->cartItems, $totals);

    expect($order->discount_amount)->toBe('59.99')
        ->and($order->total_price)->toBe('590.00');
});

test('create handles null notes', function () {
    $totals = $this->totals;
    unset($totals['notes']);

    $order = $this->orderService->create($this->customer, $this->cartItems, $totals);

    expect($order->notes)->toBeNull();
});

test('create uses database transaction', function () {
    // Verify that if an exception occurs, the order is not created
    $invalidCartItems = collect([
        [
            'variant_id' => 999, // Non-existent variant
            'product_id' => 999,
            'quantity' => 2,
            'price' => 299.99,
            'product_name' => 'Invalid Product',
            'size' => 'M',
            'color' => 'Black',
        ],
    ]);

    try {
        $this->orderService->create($this->customer, $invalidCartItems, $this->totals);
    } catch (\Exception $e) {
        // Expected exception
    }

    // Verify no order was created
    expect(Order::count())->toBe(0);
});

test('create returns order with relationships loaded', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    expect($order->relationLoaded('customer'))->toBeTrue()
        ->and($order->relationLoaded('items'))->toBeTrue()
        ->and($order->items->first()->relationLoaded('product'))->toBeTrue()
        ->and($order->items->first()->relationLoaded('variant'))->toBeTrue();
});

// updateStatus method tests
test('updateStatus updates order status correctly', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $updatedOrder = $this->orderService->updateStatus($order, 'confirmed');

    expect($updatedOrder->order_status)->toBe('confirmed');
});

test('updateStatus allows valid status transitions', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $this->orderService->updateStatus($order, 'confirmed');
    $order->refresh();
    expect($order->order_status)->toBe('confirmed');

    $this->orderService->updateStatus($order, 'preparing');
    $order->refresh();
    expect($order->order_status)->toBe('preparing');

    $this->orderService->updateStatus($order, 'shipped');
    $order->refresh();
    expect($order->order_status)->toBe('shipped');

    $this->orderService->updateStatus($order, 'delivered');
    $order->refresh();
    expect($order->order_status)->toBe('delivered');
});

test('updateStatus updates payment_status to paid when order is delivered with COD', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $updatedOrder = $this->orderService->updateStatus($order, 'delivered');

    expect($updatedOrder->order_status)->toBe('delivered')
        ->and($updatedOrder->payment_status)->toBe('paid');
});

test('updateStatus does not update payment_status for online payment when delivered', function () {
    $totals = $this->totals;
    $totals['payment_method'] = 'online';

    $order = $this->orderService->create($this->customer, $this->cartItems, $totals);
    $order->update(['payment_status' => 'pending']);

    $updatedOrder = $this->orderService->updateStatus($order, 'delivered');

    // Payment status should remain pending for online payment
    expect($updatedOrder->payment_status)->toBe('pending');
});

test('updateStatus allows cancellation from any status except delivered', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $this->orderService->updateStatus($order, 'confirmed');
    $updatedOrder = $this->orderService->updateStatus($order, 'cancelled');

    expect($updatedOrder->order_status)->toBe('cancelled');
});

test('updateStatus prevents changing status of delivered orders', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $this->orderService->updateStatus($order, 'delivered');

    $this->orderService->updateStatus($order, 'cancelled');
})->throws(Exception::class, 'Cannot change status of delivered orders');

test('updateStatus throws exception for invalid status', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $this->orderService->updateStatus($order, 'invalid_status');
})->throws(InvalidArgumentException::class, 'Invalid order status: invalid_status');

test('updateStatus returns fresh order instance', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $updatedOrder = $this->orderService->updateStatus($order, 'confirmed');

    expect($updatedOrder->id)->toBe($order->id)
        ->and($updatedOrder->order_status)->toBe('confirmed');
});

// cancel method tests
test('cancel updates order status to cancelled', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $cancelledOrder = $this->orderService->cancel($order);

    expect($cancelledOrder->order_status)->toBe('cancelled');
});

test('cancel restores stock for all order items', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    // Manually decrement stock to simulate order processing
    $this->stockService->decrementStock($this->variant->id, 2);
    $this->variant->refresh();
    $originalStock = $this->variant->stock;

    $this->orderService->cancel($order);

    $this->variant->refresh();
    expect($this->variant->stock)->toBe($originalStock + 2);
});

test('cancel restores stock for multiple order items', function () {
    $variant2 = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $cartItems = collect([
        [
            'variant_id' => $this->variant->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'price' => 299.99,
            'product_name' => 'Premium Tee',
            'size' => 'M',
            'color' => 'Black',
        ],
        [
            'variant_id' => $variant2->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'price' => 299.99,
            'product_name' => 'Premium Tee',
            'size' => 'L',
            'color' => 'White',
        ],
    ]);

    $order = $this->orderService->create($this->customer, $cartItems, $this->totals);

    // Manually decrement stock
    $this->stockService->decrementStock($this->variant->id, 2);
    $this->stockService->decrementStock($variant2->id, 1);

    $this->variant->refresh();
    $variant2->refresh();
    $originalStock1 = $this->variant->stock;
    $originalStock2 = $variant2->stock;

    $this->orderService->cancel($order);

    $this->variant->refresh();
    $variant2->refresh();

    expect($this->variant->stock)->toBe($originalStock1 + 2)
        ->and($variant2->stock)->toBe($originalStock2 + 1);
});

test('cancel prevents cancelling delivered orders', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $this->orderService->updateStatus($order, 'delivered');

    $this->orderService->cancel($order);
})->throws(Exception::class, 'Cannot cancel delivered orders');

test('cancel uses database transaction', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    // Manually decrement stock
    $this->stockService->decrementStock($this->variant->id, 2);
    $this->variant->refresh();
    $stockBeforeCancel = $this->variant->stock;

    // Simulate transaction rollback by wrapping in a transaction that throws
    try {
        DB::transaction(function () use ($order) {
            $this->orderService->cancel($order);
            throw new Exception('Test rollback');
        });
    } catch (Exception $e) {
        // Expected exception
    }

    $order->refresh();
    $this->variant->refresh();

    // Order status should remain unchanged due to rollback
    expect($order->order_status)->not->toBe('cancelled')
        ->and($this->variant->stock)->toBe($stockBeforeCancel);
});

test('cancel returns order with relationships loaded', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $cancelledOrder = $this->orderService->cancel($order);

    expect($cancelledOrder->relationLoaded('customer'))->toBeTrue()
        ->and($cancelledOrder->relationLoaded('items'))->toBeTrue()
        ->and($cancelledOrder->items->first()->relationLoaded('product'))->toBeTrue()
        ->and($cancelledOrder->items->first()->relationLoaded('variant'))->toBeTrue();
});

test('cancel can be called on pending orders', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $cancelledOrder = $this->orderService->cancel($order);

    expect($cancelledOrder->order_status)->toBe('cancelled');
});

test('cancel can be called on confirmed orders', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $this->orderService->updateStatus($order, 'confirmed');

    $cancelledOrder = $this->orderService->cancel($order);

    expect($cancelledOrder->order_status)->toBe('cancelled');
});

test('cancel can be called on preparing orders', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $this->orderService->updateStatus($order, 'confirmed');
    $this->orderService->updateStatus($order, 'preparing');

    $cancelledOrder = $this->orderService->cancel($order);

    expect($cancelledOrder->order_status)->toBe('cancelled');
});

test('cancel can be called on shipped orders', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $this->orderService->updateStatus($order, 'confirmed');
    $this->orderService->updateStatus($order, 'preparing');
    $this->orderService->updateStatus($order, 'shipped');

    $cancelledOrder = $this->orderService->cancel($order);

    expect($cancelledOrder->order_status)->toBe('cancelled');
});

// getCustomerOrders method tests
test('getCustomerOrders returns all orders for a customer', function () {
    $order1 = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $order2 = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $orders = $this->orderService->getCustomerOrders($this->customer);

    expect($orders)->toHaveCount(2)
        ->and($orders->pluck('id')->toArray())->toContain($order1->id, $order2->id);
});

test('getCustomerOrders returns empty collection when customer has no orders', function () {
    $customer2 = Customer::create([
        'full_name' => 'Jane Doe',
        'phone' => '01987654321',
        'city' => 'Alexandria',
        'address' => '456 Another Street',
    ]);

    $orders = $this->orderService->getCustomerOrders($customer2);

    expect($orders)->toHaveCount(0);
});

test('getCustomerOrders returns orders in descending order by creation date', function () {
    $order1 = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    sleep(1); // Ensure different timestamps
    $order2 = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $orders = $this->orderService->getCustomerOrders($this->customer);

    expect($orders->first()->id)->toBe($order2->id)
        ->and($orders->last()->id)->toBe($order1->id);
});

test('getCustomerOrders includes order relationships', function () {
    $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $orders = $this->orderService->getCustomerOrders($this->customer);

    $order = $orders->first();
    expect($order->relationLoaded('items'))->toBeTrue()
        ->and($order->relationLoaded('payment'))->toBeTrue()
        ->and($order->items->first()->relationLoaded('product'))->toBeTrue()
        ->and($order->items->first()->relationLoaded('variant'))->toBeTrue();
});

test('getCustomerOrders does not return orders from other customers', function () {
    $customer2 = Customer::create([
        'full_name' => 'Jane Doe',
        'phone' => '01987654321',
        'city' => 'Alexandria',
        'address' => '456 Another Street',
    ]);

    $order1 = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $order2 = $this->orderService->create($customer2, $this->cartItems, $this->totals);

    $orders = $this->orderService->getCustomerOrders($this->customer);

    expect($orders)->toHaveCount(1)
        ->and($orders->first()->id)->toBe($order1->id);
});

// trackOrder method tests
test('trackOrder returns order when order number and phone match', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $orderNumber = $order->order_number;

    $trackedOrder = $this->orderService->trackOrder($orderNumber, $this->customer->phone);

    expect($trackedOrder)->not->toBeNull()
        ->and($trackedOrder->id)->toBe($order->id);
});

test('trackOrder returns null when order number does not exist', function () {
    $trackedOrder = $this->orderService->trackOrder('ORD-999999', $this->customer->phone);

    expect($trackedOrder)->toBeNull();
});

test('trackOrder returns null when phone does not match', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $orderNumber = $order->order_number;

    $trackedOrder = $this->orderService->trackOrder($orderNumber, '01999999999');

    expect($trackedOrder)->toBeNull();
});

test('trackOrder includes order relationships', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $orderNumber = $order->order_number;

    $trackedOrder = $this->orderService->trackOrder($orderNumber, $this->customer->phone);

    expect($trackedOrder->relationLoaded('customer'))->toBeTrue()
        ->and($trackedOrder->relationLoaded('items'))->toBeTrue()
        ->and($trackedOrder->relationLoaded('payment'))->toBeTrue()
        ->and($trackedOrder->items->first()->relationLoaded('product'))->toBeTrue()
        ->and($trackedOrder->items->first()->relationLoaded('variant'))->toBeTrue();
});

test('trackOrder handles order number with leading zeros', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $orderNumber = 'ORD-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);

    $trackedOrder = $this->orderService->trackOrder($orderNumber, $this->customer->phone);

    expect($trackedOrder)->not->toBeNull()
        ->and($trackedOrder->id)->toBe($order->id);
});

test('trackOrder handles order number without ORD prefix', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $orderNumber = (string) $order->id;

    $trackedOrder = $this->orderService->trackOrder($orderNumber, $this->customer->phone);

    expect($trackedOrder)->not->toBeNull()
        ->and($trackedOrder->id)->toBe($order->id);
});

// Edge cases and integration tests
test('create and cancel workflow maintains stock consistency', function () {
    $originalStock = $this->variant->stock;

    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    // Manually decrement stock to simulate COD order
    $this->stockService->decrementStock($this->variant->id, 2);

    $this->orderService->cancel($order);

    $this->variant->refresh();

    // Stock should be back to original after cancel
    expect($this->variant->stock)->toBe($originalStock);
});

test('multiple orders for same customer are tracked correctly', function () {
    $order1 = $this->orderService->create($this->customer, $this->cartItems, $this->totals);
    $order2 = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    $orders = $this->orderService->getCustomerOrders($this->customer);

    expect($orders)->toHaveCount(2);
});

test('order status transitions follow expected workflow', function () {
    $order = $this->orderService->create($this->customer, $this->cartItems, $this->totals);

    expect($order->order_status)->toBe('pending');

    $order = $this->orderService->updateStatus($order, 'confirmed');
    expect($order->order_status)->toBe('confirmed');

    $order = $this->orderService->updateStatus($order, 'preparing');
    expect($order->order_status)->toBe('preparing');

    $order = $this->orderService->updateStatus($order, 'shipped');
    expect($order->order_status)->toBe('shipped');

    $order = $this->orderService->updateStatus($order, 'delivered');
    expect($order->order_status)->toBe('delivered');
});

test('create handles decimal prices correctly', function () {
    $totals = [
        'subtotal' => 123.45,
        'shipping_fee' => 50.00,
        'discount_amount' => 12.34,
        'total_price' => 161.11,
        'payment_method' => 'cod',
    ];

    $order = $this->orderService->create($this->customer, $this->cartItems, $totals);

    expect($order->subtotal)->toBe('123.45')
        ->and($order->shipping_fee)->toBe('50.00')
        ->and($order->discount_amount)->toBe('12.34')
        ->and($order->total_price)->toBe('161.11');
});

test('create works with free shipping', function () {
    $totals = $this->totals;
    $totals['shipping_fee'] = 0.00;
    $totals['total_price'] = 599.98;

    $order = $this->orderService->create($this->customer, $this->cartItems, $totals);

    expect($order->shipping_fee)->toBe('0.00')
        ->and($order->total_price)->toBe('599.98');
});
