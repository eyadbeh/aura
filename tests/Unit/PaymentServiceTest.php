<?php

use App\DTOs\PaymentResponseDTO;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Set up Paymob configuration
    Config::set('services.paymob.api_key', 'test_api_key');
    Config::set('services.paymob.integration_id', '12345');
    Config::set('services.paymob.iframe_id', '67890');
    Config::set('services.paymob.hmac_secret', 'test_hmac_secret');
    Config::set('services.paymob.base_url', 'https://accept.paymob.com/api');

    $this->paymentService = new PaymentService();

    // Create test customer
    $this->customer = Customer::create([
        'full_name' => 'John Doe',
        'phone' => '01234567890',
        'city' => 'Cairo',
        'address' => '123 Test Street, Test District',
    ]);

    // Create test order
    $this->order = Order::create([
        'customer_id' => $this->customer->id,
        'subtotal' => 500.00,
        'shipping_fee' => 50.00,
        'discount_amount' => 0.00,
        'total_price' => 550.00,
        'payment_method' => 'cod',
        'payment_status' => 'pending',
        'order_status' => 'pending',
        'notes' => null,
    ]);
});

// processCOD tests
test('processCOD creates payment record with correct attributes', function () {
    $payment = $this->paymentService->processCOD($this->order);

    expect($payment)->toBeInstanceOf(Payment::class)
        ->and($payment->order_id)->toBe($this->order->id)
        ->and($payment->method)->toBe('cod')
        ->and($payment->status)->toBe('pending')
        ->and($payment->transaction_id)->toBeNull()
        ->and($payment->payment_proof)->toBeNull();
});

test('processCOD persists payment to database', function () {
    $payment = $this->paymentService->processCOD($this->order);

    $this->assertDatabaseHas('payments', [
        'id' => $payment->id,
        'order_id' => $this->order->id,
        'method' => 'cod',
        'status' => 'pending',
    ]);
});

test('processCOD logs payment creation', function () {
    Log::shouldReceive('info')
        ->once()
        ->with('COD payment created', \Mockery::on(function ($context) {
            return isset($context['order_id']) && isset($context['payment_id']);
        }));

    $this->paymentService->processCOD($this->order);
});

test('processCOD creates payment for different orders', function () {
    $order2 = Order::create([
        'customer_id' => $this->customer->id,
        'subtotal' => 300.00,
        'shipping_fee' => 50.00,
        'discount_amount' => 0.00,
        'total_price' => 350.00,
        'payment_method' => 'cod',
        'payment_status' => 'pending',
        'order_status' => 'pending',
        'notes' => null,
    ]);

    $payment1 = $this->paymentService->processCOD($this->order);
    $payment2 = $this->paymentService->processCOD($order2);

    expect($payment1->order_id)->toBe($this->order->id)
        ->and($payment2->order_id)->toBe($order2->id)
        ->and($payment1->id)->not->toBe($payment2->id);
});

// processOnlinePayment tests
test('processOnlinePayment creates payment record with online method', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response(['token' => 'test_payment_key'], 200),
    ]);

    $result = $this->paymentService->processOnlinePayment($this->order);

    $this->assertDatabaseHas('payments', [
        'order_id' => $this->order->id,
        'method' => 'online',
        'status' => 'pending',
    ]);
});

test('processOnlinePayment returns success response with redirect URL', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response(['token' => 'test_payment_key'], 200),
    ]);

    $result = $this->paymentService->processOnlinePayment($this->order);

    expect($result)->toBeInstanceOf(PaymentResponseDTO::class)
        ->and($result->success)->toBeTrue()
        ->and($result->redirectUrl)->toContain('accept.paymob.com')
        ->and($result->redirectUrl)->toContain('test_payment_key')
        ->and($result->errorMessage)->toBeNull();
});

test('processOnlinePayment returns failure when authentication fails', function () {
    Http::fake([
        '*/auth/tokens' => Http::response([], 401),
    ]);

    $result = $this->paymentService->processOnlinePayment($this->order);

    expect($result)->toBeInstanceOf(PaymentResponseDTO::class)
        ->and($result->success)->toBeFalse()
        ->and($result->redirectUrl)->toBe('')
        ->and($result->errorMessage)->toContain('Failed to initialize payment gateway');
});

test('processOnlinePayment returns failure when order registration fails', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response([], 400),
    ]);

    $result = $this->paymentService->processOnlinePayment($this->order);

    expect($result)->toBeInstanceOf(PaymentResponseDTO::class)
        ->and($result->success)->toBeFalse()
        ->and($result->errorMessage)->toContain('Failed to initialize payment gateway');
});

test('processOnlinePayment returns failure when payment key generation fails', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response([], 400),
    ]);

    $result = $this->paymentService->processOnlinePayment($this->order);

    expect($result)->toBeInstanceOf(PaymentResponseDTO::class)
        ->and($result->success)->toBeFalse()
        ->and($result->errorMessage)->toContain('Failed to initialize payment gateway');
});

test('processOnlinePayment logs initialization', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response(['token' => 'test_payment_key'], 200),
    ]);

    Log::shouldReceive('info')
        ->once()
        ->with('Online payment initialized', \Mockery::on(function ($context) {
            return isset($context['order_id']) && isset($context['payment_id']);
        }));

    $this->paymentService->processOnlinePayment($this->order);
});

test('processOnlinePayment handles exceptions gracefully', function () {
    Http::fake([
        '*/auth/tokens' => function () {
            throw new \Exception('Network error');
        },
    ]);

    $result = $this->paymentService->processOnlinePayment($this->order);

    expect($result)->toBeInstanceOf(PaymentResponseDTO::class)
        ->and($result->success)->toBeFalse()
        ->and($result->errorMessage)->toContain('Failed to initialize payment gateway');
});

// handlePaymobCallback tests
test('handlePaymobCallback updates order and payment status on success', function () {
    $payment = Payment::create([
        'order_id' => $this->order->id,
        'method' => 'online',
        'status' => 'pending',
    ]);

    $callbackData = [
        'success' => true,
        'order' => $this->order->id,
        'id' => 'txn_123456',
        'amount_cents' => 55000,
    ];

    $this->paymentService->handlePaymobCallback($callbackData);

    $this->order->refresh();
    $payment->refresh();

    expect($this->order->payment_status)->toBe('paid')
        ->and($payment->status)->toBe('completed')
        ->and($payment->transaction_id)->toBe('txn_123456');
});

test('handlePaymobCallback does not update status on failure', function () {
    $payment = Payment::create([
        'order_id' => $this->order->id,
        'method' => 'online',
        'status' => 'pending',
    ]);

    $callbackData = [
        'success' => false,
        'order' => $this->order->id,
        'id' => 'txn_123456',
        'amount_cents' => 55000,
    ];

    $this->paymentService->handlePaymobCallback($callbackData);

    $this->order->refresh();
    $payment->refresh();

    expect($this->order->payment_status)->toBe('pending')
        ->and($payment->status)->toBe('pending');
});

test('handlePaymobCallback handles missing order gracefully', function () {
    $callbackData = [
        'success' => true,
        'order' => 999999,
        'id' => 'txn_123456',
        'amount_cents' => 55000,
    ];

    // Should not throw exception
    $this->paymentService->handlePaymobCallback($callbackData);

    expect(true)->toBeTrue();
});

test('handlePaymobCallback handles missing payment record gracefully', function () {
    $callbackData = [
        'success' => true,
        'order' => $this->order->id,
        'id' => 'txn_123456',
        'amount_cents' => 55000,
    ];

    // Should not throw exception even without payment record
    $this->paymentService->handlePaymobCallback($callbackData);

    expect(true)->toBeTrue();
});

test('handlePaymobCallback logs successful payment', function () {
    $payment = Payment::create([
        'order_id' => $this->order->id,
        'method' => 'online',
        'status' => 'pending',
    ]);

    Log::shouldReceive('info')
        ->once()
        ->with('Payment successful via Paymob', \Mockery::on(function ($context) {
            return isset($context['order_id']) && isset($context['transaction_id']);
        }));

    $callbackData = [
        'success' => true,
        'order' => $this->order->id,
        'id' => 'txn_123456',
        'amount_cents' => 55000,
    ];

    $this->paymentService->handlePaymobCallback($callbackData);
});

test('handlePaymobCallback logs failed payment', function () {
    $payment = Payment::create([
        'order_id' => $this->order->id,
        'method' => 'online',
        'status' => 'pending',
    ]);

    Log::shouldReceive('warning')
        ->once()
        ->with('Payment failed via Paymob', \Mockery::on(function ($context) {
            return isset($context['order_id']) && isset($context['transaction_id']);
        }));

    $callbackData = [
        'success' => false,
        'order' => $this->order->id,
        'id' => 'txn_123456',
        'amount_cents' => 55000,
    ];

    $this->paymentService->handlePaymobCallback($callbackData);
});

test('handlePaymobCallback handles exceptions gracefully', function () {
    $callbackData = [
        'success' => true,
        // Missing required fields to trigger exception
    ];

    // Should not throw exception
    $this->paymentService->handlePaymobCallback($callbackData);

    expect(true)->toBeTrue();
});

// verifyPaymobTransaction tests
test('verifyPaymobTransaction returns true for successful transaction', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/acceptance/transactions/*' => Http::response(['success' => true], 200),
    ]);

    $result = $this->paymentService->verifyPaymobTransaction('txn_123456');

    expect($result)->toBeTrue();
});

test('verifyPaymobTransaction returns false for failed transaction', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/acceptance/transactions/*' => Http::response(['success' => false], 200),
    ]);

    $result = $this->paymentService->verifyPaymobTransaction('txn_123456');

    expect($result)->toBeFalse();
});

test('verifyPaymobTransaction returns false when authentication fails', function () {
    Http::fake([
        '*/auth/tokens' => Http::response([], 401),
    ]);

    $result = $this->paymentService->verifyPaymobTransaction('txn_123456');

    expect($result)->toBeFalse();
});

test('verifyPaymobTransaction returns false when API request fails', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/acceptance/transactions/*' => Http::response([], 404),
    ]);

    $result = $this->paymentService->verifyPaymobTransaction('txn_123456');

    expect($result)->toBeFalse();
});

test('verifyPaymobTransaction handles exceptions gracefully', function () {
    Http::fake([
        '*/auth/tokens' => function () {
            throw new \Exception('Network error');
        },
    ]);

    $result = $this->paymentService->verifyPaymobTransaction('txn_123456');

    expect($result)->toBeFalse();
});

test('verifyPaymobTransaction logs verification result', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/acceptance/transactions/*' => Http::response(['success' => true], 200),
    ]);

    Log::shouldReceive('info')
        ->once()
        ->with('Paymob transaction verified', \Mockery::on(function ($context) {
            return isset($context['transaction_id']) && isset($context['success']);
        }));

    $this->paymentService->verifyPaymobTransaction('txn_123456');
});

// Integration tests
test('complete payment flow for COD order', function () {
    $payment = $this->paymentService->processCOD($this->order);

    expect($payment->method)->toBe('cod')
        ->and($payment->status)->toBe('pending')
        ->and($this->order->payment_method)->toBe('cod');
});

test('complete payment flow for online payment', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response(['token' => 'test_payment_key'], 200),
    ]);

    $this->order->update(['payment_method' => 'online']);

    $result = $this->paymentService->processOnlinePayment($this->order);

    expect($result->success)->toBeTrue();

    $payment = $this->order->payment;

    expect($payment->method)->toBe('online')
        ->and($payment->status)->toBe('pending');

    // Simulate successful callback
    $callbackData = [
        'success' => true,
        'order' => $this->order->id,
        'id' => 'txn_123456',
        'amount_cents' => 55000,
    ];

    $this->paymentService->handlePaymobCallback($callbackData);

    $this->order->refresh();
    $payment->refresh();

    expect($this->order->payment_status)->toBe('paid')
        ->and($payment->status)->toBe('completed')
        ->and($payment->transaction_id)->toBe('txn_123456');
});

test('payment service handles multiple orders independently', function () {
    $order2 = Order::create([
        'customer_id' => $this->customer->id,
        'subtotal' => 300.00,
        'shipping_fee' => 50.00,
        'discount_amount' => 0.00,
        'total_price' => 350.00,
        'payment_method' => 'cod',
        'payment_status' => 'pending',
        'order_status' => 'pending',
        'notes' => null,
    ]);

    $payment1 = $this->paymentService->processCOD($this->order);
    $payment2 = $this->paymentService->processCOD($order2);

    expect($payment1->order_id)->toBe($this->order->id)
        ->and($payment2->order_id)->toBe($order2->id)
        ->and($payment1->id)->not->toBe($payment2->id);
});

test('payment service converts order total to cents correctly', function () {
    $amountCentsReceived = null;

    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response(['token' => 'test_payment_key'], 200),
    ]);

    $this->paymentService->processOnlinePayment($this->order);

    // Verify the request was made with correct amount
    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'ecommerce/orders') &&
               $request['amount_cents'] === 55000;
    });
});

test('payment service includes customer details in payment key request', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response(['token' => 'test_payment_key'], 200),
    ]);

    $this->paymentService->processOnlinePayment($this->order);

    // Verify the request was made with correct customer details
    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'acceptance/payment_keys') &&
               $request['billing_data']['first_name'] === 'John Doe' &&
               $request['billing_data']['phone_number'] === '01234567890' &&
               $request['billing_data']['city'] === 'Cairo' &&
               $request['billing_data']['street'] === '123 Test Street, Test District';
    });
});

test('payment service uses correct integration ID', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response(['token' => 'test_payment_key'], 200),
    ]);

    $this->paymentService->processOnlinePayment($this->order);

    // Verify the request was made with correct integration ID
    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'acceptance/payment_keys') &&
               $request['integration_id'] === 12345;
    });
});

test('payment service uses correct iframe ID in redirect URL', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response(['token' => 'test_payment_key'], 200),
    ]);

    $result = $this->paymentService->processOnlinePayment($this->order);

    expect($result->redirectUrl)->toContain('67890'); // iframe_id
});

// Edge cases
test('processCOD works with zero total order', function () {
    $this->order->update(['total_price' => 0.00]);

    $payment = $this->paymentService->processCOD($this->order);

    expect($payment->method)->toBe('cod')
        ->and($payment->status)->toBe('pending');
});

test('processOnlinePayment works with large order amounts', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response(['token' => 'test_payment_key'], 200),
    ]);

    $this->order->update(['total_price' => 99999.99]);

    $result = $this->paymentService->processOnlinePayment($this->order);

    expect($result->success)->toBeTrue();
});

test('handlePaymobCallback handles decimal amounts correctly', function () {
    $payment = Payment::create([
        'order_id' => $this->order->id,
        'method' => 'online',
        'status' => 'pending',
    ]);

    $callbackData = [
        'success' => true,
        'order' => $this->order->id,
        'id' => 'txn_123456',
        'amount_cents' => 55099, // 550.99 EGP
    ];

    $this->paymentService->handlePaymobCallback($callbackData);

    $payment->refresh();

    expect($payment->status)->toBe('completed');
});
