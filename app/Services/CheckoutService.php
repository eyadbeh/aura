<?php

namespace App\Services;

use App\DTOs\CheckoutDTO;
use App\DTOs\PaymentResponseDTO;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Repositories\CustomerRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckoutService
{
    private ?PaymentResponseDTO $lastPaymentResponse = null;

    public function __construct(
        private CustomerRepository $customerRepo,
        private OrderService $orderService,
        private PaymentService $paymentService,
        private StockService $stockService,
        private CartService $cartService,
        private ShippingService $shippingService
    ) {}

    /**
     * Process the complete checkout flow.
     * Steps:
     * 1. Validate stock availability
     * 2. Find or create customer
     * 3. Calculate totals with shipping and discounts
     * 4. Create order with pending status
     * 5. Process payment based on method
     * 6. Update stock if payment successful or COD
     * 7. Clear cart
     * 8. Return order
     *
     * @param CheckoutDTO $data
     * @return Order
     * @throws \Exception
     */
    public function processCheckout(CheckoutDTO $data): Order
    {
        $this->lastPaymentResponse = null;

        return DB::transaction(function () use ($data) {
            // Step 1: Get cart items and validate stock
            $cartItems = $this->cartService->getItems();

            if ($cartItems->isEmpty()) {
                throw new \Exception('Cart is empty. Cannot process checkout.');
            }

            $stockValidation = $this->stockService->validateCartStock($cartItems);

            if (!$stockValidation['valid']) {
                $errorMessages = collect($stockValidation['errors'])
                    ->pluck('message')
                    ->implode(' ');
                throw new \Exception('Stock validation failed: ' . $errorMessages);
            }

            // Step 2: Find or create customer
            $customer = $this->findOrCreateCustomer($data);

            // Step 3: Calculate order totals
            $totals = $this->calculateOrderTotal($cartItems, $data->discountCode, $data->city);
            $totals['payment_method'] = $data->paymentMethod;
            $totals['notes'] = $data->notes;

            // Step 4: Create order
            $order = $this->orderService->create($customer, $cartItems, $totals);

            // Step 5: Process payment based on method
            if ($data->paymentMethod === 'cod') {
                // COD: Create payment record and decrement stock immediately
                $this->paymentService->processCOD($order);

                // Take stock under a row lock; a concurrent checkout that sold the last item rolls this order back
                foreach ($cartItems as $item) {
                    $this->stockService->reserve($item['variant_id'], $item['quantity']);
                }

                Log::info('COD checkout completed', [
                    'order_id' => $order->id,
                    'customer_id' => $customer->id,
                ]);
            } elseif ($data->paymentMethod === 'online') {
                // Online payment: Process through payment gateway
                $paymentResponse = $this->paymentService->processOnlinePayment($order);
                $this->lastPaymentResponse = $paymentResponse;

                if (!$paymentResponse->success) {
                    throw new \Exception($paymentResponse->errorMessage ?? 'Payment processing failed.');
                }

                // Note: Stock will be decremented after successful payment callback
                // The payment callback handler will update order status and decrement stock

                Log::info('Online payment initiated', [
                    'order_id' => $order->id,
                    'customer_id' => $customer->id,
                    'redirect_url' => $paymentResponse->redirectUrl,
                ]);
            } else {
                throw new \Exception('Invalid payment method: ' . $data->paymentMethod);
            }

            // Step 7: Clear cart
            $this->cartService->clear();

            return $order;
        });
    }

    /**
     * Get the payment response generated during the most recent online checkout.
     */
    public function getLastPaymentResponse(): ?PaymentResponseDTO
    {
        return $this->lastPaymentResponse;
    }

    /**
     * Find existing customer by phone or create a new one.
     *
     * @param CheckoutDTO $data
     * @return Customer
     */
    private function findOrCreateCustomer(CheckoutDTO $data): Customer
    {
        return $this->customerRepo->findOrCreate([
            'full_name' => $data->fullName,
            'phone' => $data->phone,
            'city' => $data->city,
            'address' => $data->address,
        ]);
    }

    /**
     * Calculate order totals including subtotal, shipping, discount, and total.
     *
     * @param Collection $items
     * @param string|null $discountCode
     * @param string|null $city
     * @return array
     * @throws \Exception
     */
    private function calculateOrderTotal(Collection $items, ?string $discountCode, ?string $city = null): array
    {
        // Calculate subtotal
        $subtotal = $items->sum(function ($item) {
            return $item['price'] * $item['quantity'];
        });

        // Calculate shipping fee (city-aware)
        $shippingFee = $this->shippingService->calculateShippingFee($subtotal, $city);

        // Calculate discount
        $discountAmount = 0.00;

        if ($discountCode) {
            $coupon = Coupon::where('code', $discountCode)->first();

            if (!$coupon) {
                throw new \Exception('Invalid discount code: ' . $discountCode);
            }

            if (!$coupon->isValid()) {
                throw new \Exception('Discount code has expired or is inactive: ' . $discountCode);
            }

            $discountAmount = $coupon->calculateDiscount($subtotal);

            Log::info('Discount applied', [
                'code' => $discountCode,
                'discount_percent' => $coupon->discount_percent,
                'discount_amount' => $discountAmount,
            ]);
        }

        // Calculate total
        $total = $subtotal + $shippingFee - $discountAmount;

        // Ensure total is not negative
        $total = max(0, $total);

        return [
            'subtotal' => round($subtotal, 2),
            'shipping_fee' => round($shippingFee, 2),
            'discount_amount' => round($discountAmount, 2),
            'total_price' => round($total, 2),
        ];
    }
}
