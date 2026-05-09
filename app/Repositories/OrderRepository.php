<?php

namespace App\Repositories;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class OrderRepository
{
    /**
     * Get all orders with optional filtering and pagination.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getFiltered(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Order::query()
            ->with(['customer', 'items.product', 'items.variant', 'payment'])
            ->orderBy('created_at', 'desc');

        // Filter by order status
        if (!empty($filters['order_status'])) {
            $query->where('order_status', $filters['order_status']);
        }

        // Filter by payment status
        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        // Search by order number or customer phone
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                // Search by order ID (extract numeric part from order number)
                if (preg_match('/\d+/', $search, $matches)) {
                    $orderId = ltrim($matches[0], '0');
                    if ($orderId !== '') {
                        $q->orWhere('id', $orderId);
                    }
                }

                // Search by customer phone
                $q->orWhereHas('customer', function ($customerQuery) use ($search) {
                    $customerQuery->where('phone', 'like', '%' . $search . '%');
                });
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Find an order by ID with relationships.
     *
     * @param int $id
     * @return Order|null
     */
    public function findWithDetails(int $id): ?Order
    {
        return Order::with([
            'customer',
            'items.product',
            'items.variant',
            'payment'
        ])->find($id);
    }

    /**
     * Find an order by order number and customer phone for tracking.
     *
     * @param string $orderNumber
     * @param string $phone
     * @return Order|null
     */
    public function findByOrderNumberAndPhone(string $orderNumber, string $phone): ?Order
    {
        // Extract order ID from order number (format: ORD-000001)
        $orderId = null;
        if (preg_match('/\d+/', $orderNumber, $matches)) {
            $orderId = ltrim($matches[0], '0');
        }

        if ($orderId === null || $orderId === '') {
            return null;
        }

        return Order::with([
            'customer',
            'items.product',
            'items.variant',
            'payment'
        ])
            ->where('id', $orderId)
            ->whereHas('customer', function ($query) use ($phone) {
                $query->where('phone', $phone);
            })
            ->first();
    }

    /**
     * Get recent orders.
     *
     * @param int $limit
     * @return Collection
     */
    public function getRecent(int $limit = 10): Collection
    {
        return Order::with(['customer', 'payment'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get orders by customer ID.
     *
     * @param int $customerId
     * @return Collection
     */
    public function getByCustomer(int $customerId): Collection
    {
        return Order::with(['items.product', 'items.variant', 'payment'])
            ->where('customer_id', $customerId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Calculate total revenue from completed orders.
     *
     * @return float
     */
    public function getTotalRevenue(): float
    {
        return Order::where('payment_status', 'paid')->sum('total_price');
    }

    /**
     * Get order count.
     *
     * @return int
     */
    public function getCount(): int
    {
        return Order::count();
    }

    /**
     * Update order status.
     *
     * @param Order $order
     * @param string $status
     * @return Order
     */
    public function updateStatus(Order $order, string $status): Order
    {
        $order->update(['order_status' => $status]);

        // If order is marked as delivered and payment method is COD, update payment status
        if ($status === 'delivered' && $order->payment_method === 'cod') {
            $order->update(['payment_status' => 'paid']);
        }

        return $order->fresh();
    }

    /**
     * Update payment status.
     *
     * @param Order $order
     * @param string $status
     * @return Order
     */
    public function updatePaymentStatus(Order $order, string $status): Order
    {
        $order->update(['payment_status' => $status]);
        return $order->fresh();
    }
}
