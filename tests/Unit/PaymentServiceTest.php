<?php

use App\DTOs\PaymentResponseDTO;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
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
/**
 * A signed transaction, in the nested shape Paymob sends to the server.
 */
function paymobTransaction(array $overrides = []): array
{
    return array_replace([
        'amount_cents' => 55000,
        'created_at' => '2026-05-10T12:30:00.000000',
        'currency' => 'EGP',
        'error_occured' => false,
        'has_parent_transaction' => false,
        'id' => 987654,
        'integration_id' => 12345,
        'is_3d_secure' => true,
        'is_auth' => false,
        'is_capture' => false,
        'is_refunded' => false,
        'is_standalone_payment' => true,
        'is_voided' => false,
        'order' => ['id' => 123456],
        'owner' => 4705,
        'pending' => false,
        'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'],
        'success' => true,
    ], $overrides);
}

/**
 * Signs independently of the service, so the test fails if the service changes the field order.
 */
function paymobSignature(array $t, string $secret = 'test_hmac_secret'): string
{
    $text = fn ($value) => is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;

    return hash_hmac('sha512', implode('', array_map($text, [
        $t['amount_cents'], $t['created_at'], $t['currency'], $t['error_occured'],
        $t['has_parent_transaction'], $t['id'], $t['integration_id'], $t['is_3d_secure'],
        $t['is_auth'], $t['is_capture'], $t['is_refunded'], $t['is_standalone_payment'],
        $t['is_voided'], $t['order']['id'], $t['owner'], $t['pending'],
        $t['source_data']['pan'], $t['source_data']['sub_type'], $t['source_data']['type'], $t['success'],
    ])), $secret);
}

function serverCallback(array $overrides = []): array
{
    $transaction = paymobTransaction($overrides);

    return ['type' => 'TRANSACTION', 'obj' => $transaction, 'hmac' => paymobSignature($transaction)];
}

/**
 * The same transaction as query parameters, the way PHP receives the browser redirect.
 */
function redirectCallback(array $overrides = []): array
{
    $transaction = paymobTransaction($overrides);
    $query = array_map(
        fn ($value) => is_bool($value) ? ($value ? 'true' : 'false') : $value,
        array_diff_key($transaction, ['order' => 1, 'source_data' => 1])
    );

    return array_map(strval(...), $query + [
        'order' => $transaction['order']['id'],
        'source_data_pan' => $transaction['source_data']['pan'],
        'source_data_sub_type' => $transaction['source_data']['sub_type'],
        'source_data_type' => $transaction['source_data']['type'],
        'hmac' => paymobSignature($transaction),
    ]);
}

function onlinePayment(Order $order, string $gatewayOrderId = '123456'): Payment
{
    return Payment::create([
        'order_id' => $order->id,
        'method' => 'online',
        'status' => 'pending',
        'gateway_order_id' => $gatewayOrderId,
    ]);
}

test('processOnlinePayment stores the gateway order id', function () {
    Http::fake([
        '*/auth/tokens' => Http::response(['token' => 'test_auth_token'], 200),
        '*/ecommerce/orders' => Http::response(['id' => 123456], 200),
        '*/acceptance/payment_keys' => Http::response(['token' => 'test_payment_key'], 200),
    ]);

    $this->paymentService->processOnlinePayment($this->order);

    expect($this->order->payment()->first()->gateway_order_id)->toBe('123456');
});

test('handlePaymobCallback marks the order as paid', function (Closure $callback) {
    $payment = onlinePayment($this->order);

    $order = $this->paymentService->handlePaymobCallback($callback());

    expect($order->id)->toBe($this->order->id)
        ->and($this->order->refresh()->payment_status)->toBe('paid')
        ->and($payment->refresh()->status)->toBe('completed')
        ->and($payment->transaction_id)->toBe('987654');
})->with([
    'server callback' => [fn () => serverCallback()],
    'browser redirect' => [fn () => redirectCallback()],
]);

test('handlePaymobCallback rejects a callback it cannot trust', function (Closure $callback) {
    $payment = onlinePayment($this->order);

    expect($this->paymentService->handlePaymobCallback($callback()))->toBeNull()
        ->and($this->order->refresh()->payment_status)->toBe('pending')
        ->and($payment->refresh()->status)->toBe('pending');
})->with([
    'no signature' => [fn () => array_diff_key(serverCallback(), ['hmac' => 1])],
    'signed with another secret' => [fn () => array_replace(serverCallback(), [
        'hmac' => paymobSignature(paymobTransaction(), 'wrong'),
    ])],
    'failure changed to success' => [fn () => array_replace(serverCallback(['success' => false]), [
        'obj' => paymobTransaction(),
    ])],
    'amount below the order total' => [fn () => serverCallback(['amount_cents' => 100])],
]);

test('handlePaymobCallback rejects every callback when no secret is configured', function () {
    Config::set('services.paymob.hmac_secret', '');
    onlinePayment($this->order);

    $transaction = paymobTransaction();
    $callback = ['obj' => $transaction, 'hmac' => paymobSignature($transaction, '')];

    expect((new PaymentService())->handlePaymobCallback($callback))->toBeNull()
        ->and($this->order->refresh()->payment_status)->toBe('pending');
});

test('handlePaymobCallback ignores an unsigned merchant order id', function () {
    onlinePayment($this->order);
    $victim = $this->order->replicate();
    $victim->save();
    onlinePayment($victim, '999999');

    $this->paymentService->handlePaymobCallback(redirectCallback() + ['merchant_order_id' => (string) $victim->id]);

    expect($victim->refresh()->payment_status)->toBe('pending')
        ->and($this->order->refresh()->payment_status)->toBe('paid');
});

test('handlePaymobCallback takes stock once when the callback is repeated', function () {
    $variant = ProductVariant::factory()->create(['stock' => 10]);
    OrderItem::factory()->create([
        'order_id' => $this->order->id,
        'product_id' => $variant->product_id,
        'variant_id' => $variant->id,
        'quantity' => 3,
    ]);
    onlinePayment($this->order);

    $this->paymentService->handlePaymobCallback(serverCallback());
    $this->paymentService->handlePaymobCallback(redirectCallback());

    expect($variant->refresh()->stock)->toBe(7);
});

test('handlePaymobCallback leaves the order pending when payment did not succeed', function (array $overrides) {
    $payment = onlinePayment($this->order);

    $this->paymentService->handlePaymobCallback(serverCallback($overrides));

    expect($this->order->refresh()->payment_status)->toBe('pending')
        ->and($payment->refresh()->status)->toBe('pending');
})->with([
    'declined' => [['success' => false]],
    'still pending' => [['pending' => true]],
]);

test('handlePaymobCallback returns null for an unknown gateway order', function () {
    expect($this->paymentService->handlePaymobCallback(serverCallback()))->toBeNull();
});

test('handlePaymobCallback survives malformed data', function () {
    expect($this->paymentService->handlePaymobCallback(['success' => true]))->toBeNull()
        ->and($this->paymentService->handlePaymobCallback(['obj' => 'text', 'hmac' => 'x']))->toBeNull();
});

test('the redirect route opens the confirmation page only for a verified payment', function () {
    onlinePayment($this->order);

    $this->get(route('checkout.paymob.callback', ['merchant_order_id' => $this->order->id]))
        ->assertRedirect(route('checkout.failure'))
        ->assertSessionMissing('last_order_id');

    $this->get(route('checkout.paymob.callback', redirectCallback()))
        ->assertRedirect(route('checkout.success', ['order' => $this->order->id]))
        ->assertSessionHas('last_order_id', $this->order->id);
});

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

    // The callback carries the gateway order id returned above
    $this->paymentService->handlePaymobCallback(serverCallback());

    $this->order->refresh();
    $payment->refresh();

    expect($this->order->payment_status)->toBe('paid')
        ->and($payment->status)->toBe('completed')
        ->and($payment->transaction_id)->toBe('987654');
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
    // 19.99 * 100 is 1998.99... as a float, so casting without rounding would lose a piastre
    $this->order->update(['total_price' => 19.99]);
    $payment = onlinePayment($this->order);

    $this->paymentService->handlePaymobCallback(serverCallback(['amount_cents' => 1999]));

    expect($payment->refresh()->status)->toBe('completed');
});
