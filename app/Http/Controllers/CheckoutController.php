<?php

namespace App\Http\Controllers;

use App\DTOs\CheckoutDTO;
use App\Http\Requests\CheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private CheckoutService $checkoutService,
        private PaymentService $paymentService,
        private ShippingService $shippingService
    ) {}

    /**
     * Display the checkout page.
     */
    public function show()
    {
        $items = $this->cartService->getItems();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', __('storefront.cart_empty_redirect'));
        }

        $subtotal = $this->cartService->getTotal();
        $defaultShippingFee = (float) \App\Models\Setting::get('shipping_fee', 50);
        $freeShippingThreshold = (float) \App\Models\Setting::get('free_shipping_threshold', 1000);
        $cityShippingFees = $this->shippingService->getCityShippingFees();

        // Initial display uses default fee (no city selected yet)
        $shippingFee = $subtotal >= $freeShippingThreshold ? 0.00 : $defaultShippingFee;
        $total = $subtotal + $shippingFee;

        $cities = [
            'Cairo', 'Alexandria', 'Giza', 'Shubra El Kheima', 'Port Said',
            'Suez', 'Luxor', 'Mansoura', 'El-Mahalla El-Kubra', 'Tanta',
            'Asyut', 'Ismailia', 'Faiyum', 'Zagazig', 'Aswan', 'Damietta',
            'Damanhur', 'Minya', 'Beni Suef', 'Qena', 'Sohag', 'Hurghada',
            'Shibin El Kom', 'Banha', 'Kafr El Sheikh', 'Arish', 'Mallawi',
            '10th of Ramadan City', '6th of October City', 'New Cairo',
        ];

        return response()
            ->view('checkout.index', compact(
                'items', 'subtotal', 'shippingFee', 'total', 'cities',
                'defaultShippingFee', 'freeShippingThreshold', 'cityShippingFees'
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Process checkout.
     */
    public function store(CheckoutRequest $request)
    {
        try {
            $dto = new CheckoutDTO(
                fullName: $request->input('fullName'),
                phone: $request->input('phone'),
                address: $request->input('address'),
                city: $request->input('city'),
                notes: $request->input('notes'),
                paymentMethod: $request->input('paymentMethod', 'cod'),
                discountCode: $request->input('discountCode')
            );

            $order = $this->checkoutService->processCheckout($dto);
            $request->session()->put('last_order_id', $order->id);

            if ($dto->paymentMethod === 'online') {
                $paymentResponse = $this->checkoutService->getLastPaymentResponse();

                if ($paymentResponse?->success && $paymentResponse->redirectUrl !== '') {
                    return redirect()->away($paymentResponse->redirectUrl);
                }

                throw new \Exception('Payment gateway did not return a checkout URL. Please try again.');
            }

            return redirect()->route('checkout.success', ['order' => $order->id]);

        } catch (\Exception $e) {
            Log::error('Checkout failed', ['error' => $e->getMessage()]);
            return back()->withErrors(['checkout' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Display order confirmation / success page.
     */
    public function success(Request $request, int $order)
    {
        $orderModel = \App\Models\Order::with(['customer', 'items.product', 'items.variant'])
            ->findOrFail($order);

        if ((int) $request->session()->get('last_order_id') !== $orderModel->id) {
            abort(404);
        }

        $estimatedDelivery = $this->shippingService->estimateDeliveryDate(
            $orderModel->customer->city
        );

        return view('orders.confirmation', [
            'order' => $orderModel,
            'estimatedDelivery' => $estimatedDelivery,
        ]);
    }

    /**
     * Display payment failure page.
     */
    public function failure(Request $request)
    {
        return view('checkout.failure');
    }

    /**
     * Handle Paymob transaction callback/redirect.
     */
    public function paymobCallback(Request $request)
    {
        $this->paymentService->handlePaymobCallback($request->all());

        if ($request->isMethod('post') || $request->expectsJson()) {
            return response()->json(['received' => true]);
        }

        $orderId = $request->input('merchant_order_id')
            ?? $request->input('order.merchant_order_id')
            ?? (is_scalar($request->input('order')) ? $request->input('order') : null);

        if ($orderId) {
            $request->session()->put('last_order_id', (int) $orderId);
            return redirect()->route('checkout.success', ['order' => $orderId]);
        }

        return redirect()->route('checkout.failure');
    }
}
