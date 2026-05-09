<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private OrderRepository $orderRepository,
        private OrderService $orderService
    ) {}

    /**
     * Display order listing with filters.
     */
    public function index(Request $request)
    {
        $filters = $request->only(['order_status', 'payment_status', 'search']);
        $orders = $this->orderRepository->getFiltered($filters, 15);

        return view('admin.orders.index', compact('orders', 'filters'));
    }

    /**
     * Display order details.
     */
    public function show(Order $order)
    {
        $order->load(['customer', 'items.product', 'items.variant', 'payment']);
        return view('admin.orders.show', compact('order'));
    }

    /**
     * Update order status.
     */
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'order_status' => 'required|in:pending,confirmed,preparing,shipped,delivered,cancelled',
        ]);

        try {
            $newStatus = $request->input('order_status');

            if ($newStatus === 'cancelled') {
                $this->orderService->cancel($order);
            } else {
                $this->orderService->updateStatus($order, $newStatus);
            }

            return back()->with('success', 'Order status updated successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }
    }
}
