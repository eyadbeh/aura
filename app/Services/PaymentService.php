<?php

namespace App\Services;

use App\DTOs\PaymentResponseDTO;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    /**
     * Fields covered by the Paymob signature, in the order they are concatenated.
     * "error_occured" is Paymob's spelling.
     */
    private const PAYMOB_SIGNED_FIELDS = [
        'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction',
        'id', 'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded',
        'is_standalone_payment', 'is_voided', 'order.id', 'owner', 'pending',
        'source_data.pan', 'source_data.sub_type', 'source_data.type', 'success',
    ];

    private string $paymobApiKey;
    private string $paymobIntegrationId;
    private string $paymobIframeId;
    private string $paymobHmacSecret;
    private string $paymobBaseUrl;

    public function __construct(
        private ?StockService $stockService = null
    )
    {
        $this->paymobApiKey = config('services.paymob.api_key', '');
        $this->paymobIntegrationId = config('services.paymob.integration_id', '');
        $this->paymobIframeId = config('services.paymob.iframe_id', '');
        $this->paymobHmacSecret = config('services.paymob.hmac_secret', '');
        $this->paymobBaseUrl = config('services.paymob.base_url', 'https://accept.paymob.com/api');
    }

    /**
     * Process Cash on Delivery payment.
     * Creates a payment record with pending status.
     *
     * @param Order $order
     * @return Payment
     */
    public function processCOD(Order $order): Payment
    {
        // Create payment record with COD method and pending status
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'cod',
            'status' => 'pending',
            'transaction_id' => null,
            'payment_proof' => null,
        ]);

        Log::info('COD payment created', [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
        ]);

        return $payment;
    }

    /**
     * Process online payment through Paymob gateway.
     * Generates payment key and returns redirect URL.
     *
     * @param Order $order
     * @return PaymentResponseDTO
     */
    public function processOnlinePayment(Order $order): PaymentResponseDTO
    {
        try {
            // Create payment record with pending status
            $payment = Payment::create([
                'order_id' => $order->id,
                'method' => 'online',
                'status' => 'pending',
                'transaction_id' => null,
                'payment_proof' => null,
            ]);

            // Generate Paymob payment key
            $paymentKey = $this->generatePaymobPaymentKey($order);

            if (!$paymentKey) {
                Log::error('Failed to generate Paymob payment key', [
                    'order_id' => $order->id,
                ]);

                return new PaymentResponseDTO(
                    success: false,
                    redirectUrl: '',
                    transactionId: null,
                    errorMessage: 'Failed to initialize payment gateway. Please try again.'
                );
            }

            // Build Paymob iframe URL
            $redirectUrl = "https://accept.paymob.com/api/acceptance/iframes/{$this->paymobIframeId}?payment_token={$paymentKey}";

            Log::info('Online payment initialized', [
                'order_id' => $order->id,
                'payment_id' => $payment->id,
            ]);

            return new PaymentResponseDTO(
                success: true,
                redirectUrl: $redirectUrl,
                transactionId: null,
                errorMessage: null
            );
        } catch (\Exception $e) {
            Log::error('Online payment processing failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return new PaymentResponseDTO(
                success: false,
                redirectUrl: '',
                transactionId: null,
                errorMessage: 'Payment processing failed. Please try again.'
            );
        }
    }

    /**
     * Handle a Paymob callback and settle the matching order.
     *
     * Paymob sends the result twice: a server-to-server POST with the
     * transaction nested under "obj", and a browser redirect with the same
     * fields flattened into the query string. Both carry the signature in
     * the "hmac" query parameter.
     *
     * The local order is found through Paymob's order id. That id is part of
     * the signed fields, unlike merchant_order_id, so a valid signature for
     * one order cannot be replayed against another.
     *
     * @param array $data
     * @return Order|null The matching order, or null when the callback was rejected
     */
    public function handlePaymobCallback(array $data): ?Order
    {
        try {
            $transaction = $this->normalizePaymobTransaction($data);
            $context = [
                'gateway_order_id' => $transaction['order.id'],
                'transaction_id' => $transaction['id'],
            ];

            if (!$this->verifyPaymobHmac($transaction, (string) ($data['hmac'] ?? ''))) {
                Log::warning('Invalid Paymob HMAC signature', $context);
                return null;
            }

            return DB::transaction(function () use ($transaction, $context): ?Order {
                $payment = Payment::where('gateway_order_id', $transaction['order.id'])
                    ->lockForUpdate()
                    ->first();

                if (!$payment) {
                    Log::error('Payment not found for Paymob callback', $context);
                    return null;
                }

                $order = Order::with('items')->lockForUpdate()->findOrFail($payment->order_id);
                $context['order_id'] = $order->id;

                if ($transaction['success'] !== 'true' || $transaction['pending'] === 'true') {
                    Log::warning('Payment failed via Paymob', $context);
                    return $order;
                }

                if ($payment->status === 'completed') {
                    return $order;
                }

                if ((int) $transaction['amount_cents'] !== $this->toCents($order->total_price)) {
                    Log::error('Paymob amount does not match the order total', $context + [
                        'amount_cents' => $transaction['amount_cents'],
                    ]);
                    return null;
                }

                $order->payment_status = 'paid';
                $order->save();

                $payment->status = 'completed';
                $payment->transaction_id = $transaction['id'];
                $payment->save();

                foreach ($order->items as $item) {
                    $this->stockService()->decrementStock($item->variant_id, $item->quantity);
                }

                Log::info('Payment successful via Paymob', $context + [
                    'amount_cents' => $transaction['amount_cents'],
                ]);

                return $order;
            });
        } catch (\Exception $e) {
            Log::error('Paymob callback handling failed', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Verify Paymob transaction by querying the API.
     *
     * @param string $transactionId
     * @return bool
     */
    public function verifyPaymobTransaction(string $transactionId): bool
    {
        try {
            // Authenticate and get auth token
            $authToken = $this->authenticatePaymob();

            if (!$authToken) {
                Log::error('Failed to authenticate with Paymob for verification');
                return false;
            }

            // Query transaction details
            $response = Http::get("{$this->paymobBaseUrl}/acceptance/transactions/{$transactionId}", [
                'token' => $authToken,
            ]);

            if (!$response->successful()) {
                Log::error('Failed to verify Paymob transaction', [
                    'transaction_id' => $transactionId,
                    'status' => $response->status(),
                ]);
                return false;
            }

            $data = $response->json();
            $success = $data['success'] ?? false;

            Log::info('Paymob transaction verified', [
                'transaction_id' => $transactionId,
                'success' => $success,
            ]);

            return $success;
        } catch (\Exception $e) {
            Log::error('Paymob transaction verification failed', [
                'transaction_id' => $transactionId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Generate Paymob payment key with authentication flow.
     * Steps: 1) Authenticate, 2) Register order, 3) Generate payment key
     *
     * @param Order $order
     * @return string|null
     */
    private function generatePaymobPaymentKey(Order $order): ?string
    {
        try {
            // Step 1: Authenticate with Paymob
            $authToken = $this->authenticatePaymob();

            if (!$authToken) {
                Log::error('Paymob authentication failed');
                return null;
            }

            // Step 2: Register order with Paymob
            $paymobOrderId = $this->registerPaymobOrder($authToken, $order);

            if (!$paymobOrderId) {
                Log::error('Paymob order registration failed', [
                    'order_id' => $order->id,
                ]);
                return null;
            }

            // Callbacks are matched on this id because it is covered by the signature
            $order->payment()->update(['gateway_order_id' => (string) $paymobOrderId]);

            // Step 3: Generate payment key
            $paymentKey = $this->requestPaymentKey($authToken, $paymobOrderId, $order);

            if (!$paymentKey) {
                Log::error('Paymob payment key generation failed', [
                    'order_id' => $order->id,
                    'paymob_order_id' => $paymobOrderId,
                ]);
                return null;
            }

            return $paymentKey;
        } catch (\Exception $e) {
            Log::error('Paymob payment key generation exception', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return null;
        }
    }

    /**
     * Authenticate with Paymob API and get auth token.
     *
     * @return string|null
     */
    private function authenticatePaymob(): ?string
    {
        try {
            $response = Http::post("{$this->paymobBaseUrl}/auth/tokens", [
                'api_key' => $this->paymobApiKey,
            ]);

            if (!$response->successful()) {
                Log::error('Paymob authentication request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }

            $data = $response->json();
            return $data['token'] ?? null;
        } catch (\Exception $e) {
            Log::error('Paymob authentication exception', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Register order with Paymob and get Paymob order ID.
     *
     * @param string $authToken
     * @param Order $order
     * @return int|null
     */
    private function registerPaymobOrder(string $authToken, Order $order): ?int
    {
        try {
            // Convert total price to cents (Paymob expects amount in cents)
            $amountCents = $this->toCents($order->total_price);

            $response = Http::post("{$this->paymobBaseUrl}/ecommerce/orders", [
                'auth_token' => $authToken,
                'delivery_needed' => 'false',
                'amount_cents' => $amountCents,
                'currency' => 'EGP',
                'merchant_order_id' => $order->id,
                'items' => [],
            ]);

            if (!$response->successful()) {
                Log::error('Paymob order registration request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }

            $data = $response->json();
            return $data['id'] ?? null;
        } catch (\Exception $e) {
            Log::error('Paymob order registration exception', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Request payment key from Paymob.
     *
     * @param string $authToken
     * @param int $paymobOrderId
     * @param Order $order
     * @return string|null
     */
    private function requestPaymentKey(string $authToken, int $paymobOrderId, Order $order): ?string
    {
        try {
            // Convert total price to cents
            $amountCents = $this->toCents($order->total_price);

            // Get customer details
            $customer = $order->customer;

            $response = Http::post("{$this->paymobBaseUrl}/acceptance/payment_keys", [
                'auth_token' => $authToken,
                'amount_cents' => $amountCents,
                'expiration' => 3600, // 1 hour expiration
                'order_id' => $paymobOrderId,
                'billing_data' => [
                    'apartment' => 'NA',
                    'email' => 'customer@example.com',
                    'floor' => 'NA',
                    'first_name' => $customer->full_name,
                    'street' => $customer->address,
                    'building' => 'NA',
                    'phone_number' => $customer->phone,
                    'shipping_method' => 'NA',
                    'postal_code' => 'NA',
                    'city' => $customer->city,
                    'country' => 'EG',
                    'last_name' => 'NA',
                    'state' => 'NA',
                ],
                'currency' => 'EGP',
                'integration_id' => (int) $this->paymobIntegrationId,
            ]);

            if (!$response->successful()) {
                Log::error('Paymob payment key request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }

            $data = $response->json();
            return $data['token'] ?? null;
        } catch (\Exception $e) {
            Log::error('Paymob payment key request exception', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Verify the signature over the transaction fields, in Paymob's documented order.
     */
    private function verifyPaymobHmac(array $transaction, string $receivedHmac): bool
    {
        if ($this->paymobHmacSecret === '' || $receivedHmac === '') {
            return false;
        }

        $signed = implode('', array_map(
            fn (string $field) => $transaction[$field],
            self::PAYMOB_SIGNED_FIELDS
        ));

        return hash_equals(hash_hmac('sha512', $signed, $this->paymobHmacSecret), strtolower($receivedHmac));
    }

    /**
     * Reduce both callback formats to the signed fields, as strings.
     *
     * @return array<string, string>
     */
    private function normalizePaymobTransaction(array $data): array
    {
        $source = is_array($data['obj'] ?? null) ? $data['obj'] : $data;
        $transaction = [];

        foreach (self::PAYMOB_SIGNED_FIELDS as $field) {
            // PHP turns the dots of a query key into underscores: source_data.pan -> source_data_pan
            $value = data_get($source, $field) ?? $source[str_replace('.', '_', $field)] ?? null;

            if ($field === 'order.id' && $value === null) {
                $value = $source['order'] ?? null;
            }

            $transaction[$field] = match (true) {
                is_bool($value) => $value ? 'true' : 'false',
                is_scalar($value) => (string) $value,
                default => '',
            };
        }

        return $transaction;
    }

    private function toCents(float|int|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    /**
     * Lazily resolve StockService so direct unit construction remains supported.
     */
    private function stockService(): StockService
    {
        return $this->stockService ??= app(StockService::class);
    }
}
