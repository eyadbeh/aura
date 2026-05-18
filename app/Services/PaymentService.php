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
     * Handle Paymob callback after payment attempt.
     * Updates order and payment status based on callback data.
     *
     * @param array $data
     * @return void
     */
    public function handlePaymobCallback(array $data): void
    {
        try {
            // Extract callback data
            $success = filter_var($data['success'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $orderId = $this->resolvePaymobMerchantOrderId($data);
            $transactionId = $data['id'] ?? null;
            $amountCents = $data['amount_cents'] ?? 0;

            if ($this->paymobHmacSecret !== '' && app()->environment('production') && !isset($data['hmac'])) {
                Log::warning('Missing Paymob HMAC signature', [
                    'order_id' => $orderId,
                    'transaction_id' => $transactionId,
                ]);
                return;
            }

            // Verify HMAC signature if provided
            if (isset($data['hmac']) && $this->paymobHmacSecret !== '') {
                $isValid = $this->verifyPaymobHmac($data);
                if (!$isValid) {
                    Log::warning('Invalid Paymob HMAC signature', [
                        'order_id' => $orderId,
                        'transaction_id' => $transactionId,
                    ]);
                    return;
                }
            }

            if (!$orderId) {
                Log::error('Order ID missing in Paymob callback', [
                    'transaction_id' => $transactionId,
                ]);
                return;
            }

            DB::transaction(function () use ($success, $orderId, $transactionId, $amountCents) {
                // Find order by merchant order ID
                $order = Order::with(['payment', 'items'])
                    ->lockForUpdate()
                    ->find($orderId);

                if (!$order) {
                    Log::error('Order not found in Paymob callback', [
                        'order_id' => $orderId,
                        'transaction_id' => $transactionId,
                    ]);
                    return;
                }

                // Find payment record
                $payment = $order->payment;

                if (!$payment) {
                    Log::error('Payment record not found for order', [
                        'order_id' => $order->id,
                    ]);
                    return;
                }

                if ($success) {
                    if ($order->payment_status === 'paid' && $payment->status === 'completed') {
                        return;
                    }

                    // Payment successful
                    $order->payment_status = 'paid';
                    $order->save();

                    $payment->status = 'completed';
                    $payment->transaction_id = $transactionId;
                    $payment->save();

                    if ($order->payment_method === 'online') {
                        foreach ($order->items as $item) {
                            $this->stockService()->decrementStock($item->variant_id, $item->quantity);
                        }
                    }

                    Log::info('Payment successful via Paymob', [
                        'order_id' => $order->id,
                        'transaction_id' => $transactionId,
                        'amount_cents' => $amountCents,
                    ]);
                } else {
                    // Payment failed
                    Log::warning('Payment failed via Paymob', [
                        'order_id' => $order->id,
                        'transaction_id' => $transactionId,
                    ]);
                }
            });
        } catch (\Exception $e) {
            Log::error('Paymob callback handling failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $data,
            ]);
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
            $amountCents = (int) ($order->total_price * 100);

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
            $amountCents = (int) ($order->total_price * 100);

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
     * Verify Paymob HMAC signature for callback data.
     *
     * @param array $data
     * @return bool
     */
    private function verifyPaymobHmac(array $data): bool
    {
        try {
            $receivedHmac = $data['hmac'] ?? '';

            // Build HMAC string according to Paymob documentation
            $hmacString = $data['amount_cents'] ?? '';
            $hmacString .= $data['created_at'] ?? '';
            $hmacString .= $data['currency'] ?? '';
            $hmacString .= $data['error_occured'] ?? '';
            $hmacString .= $data['has_parent_transaction'] ?? '';
            $hmacString .= $data['id'] ?? '';
            $hmacString .= $data['integration_id'] ?? '';
            $hmacString .= $data['is_3d_secure'] ?? '';
            $hmacString .= $data['is_auth'] ?? '';
            $hmacString .= $data['is_capture'] ?? '';
            $hmacString .= $data['is_refunded'] ?? '';
            $hmacString .= $data['is_standalone_payment'] ?? '';
            $hmacString .= $data['is_voided'] ?? '';
            $hmacString .= $data['order']['id'] ?? '';
            $hmacString .= $data['owner'] ?? '';
            $hmacString .= $data['pending'] ?? '';
            $hmacString .= $data['source_data']['pan'] ?? '';
            $hmacString .= $data['source_data']['sub_type'] ?? '';
            $hmacString .= $data['source_data']['type'] ?? '';
            $hmacString .= $data['success'] ?? '';

            // Calculate HMAC
            $calculatedHmac = hash_hmac('sha512', $hmacString, $this->paymobHmacSecret);

            return hash_equals($calculatedHmac, $receivedHmac);
        } catch (\Exception $e) {
            Log::error('HMAC verification exception', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Resolve the local merchant order ID from Paymob callback formats.
     */
    private function resolvePaymobMerchantOrderId(array $data): ?int
    {
        $candidate = $data['merchant_order_id'] ?? null;

        if ($candidate === null && isset($data['order']) && !is_array($data['order'])) {
            $candidate = $data['order'];
        }

        if ($candidate === null && isset($data['order']) && is_array($data['order'])) {
            $candidate = $data['order']['merchant_order_id'] ?? null;
        }

        if (is_numeric($candidate)) {
            return (int) $candidate;
        }

        if (is_string($candidate) && preg_match('/\d+/', $candidate, $matches)) {
            return (int) ltrim($matches[0], '0');
        }

        return null;
    }

    /**
     * Lazily resolve StockService so direct unit construction remains supported.
     */
    private function stockService(): StockService
    {
        return $this->stockService ??= app(StockService::class);
    }
}
