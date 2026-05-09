<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use App\Services\ShippingService;
use Illuminate\Http\Request;

class OrderTrackingController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private ShippingService $shippingService
    ) {}

    /**
     * Display the order tracking form.
     */
    public function show()
    {
        return view('orders.track');
    }

    /**
     * Track an order by order number and phone.
     */
    public function track(Request $request)
    {
        $request->validate([
            'order_number' => 'required|string',
            'phone' => ['required', 'regex:/^01[0-9]{9}$/'],
        ], [
            'phone.regex' => 'Phone number must be 11 digits starting with 01.',
        ]);

        $order = $this->orderService->trackOrder(
            $request->input('order_number'),
            $request->input('phone')
        );

        if (!$order) {
            return back()->withErrors([
                'tracking' => 'No order found with the provided order number and phone number.',
            ])->withInput();
        }

        $estimatedDelivery = $this->shippingService->estimateDeliveryDate(
            $order->customer->city
        );

        return view('orders.track', [
            'order' => $order,
            'estimatedDelivery' => $estimatedDelivery,
        ]);
    }
}
