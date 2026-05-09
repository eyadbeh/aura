<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Repositories\OrderRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderService
{
    public function __construct(
        private OrderRepository $orderRepository,
        private StockService $stockService,
        private ShippingService $shippingService
    ) {}

    /**
     * Create a new order with order items.
     *
     * @param Customer $customer
     * @param Collection $items Cart items collection
     * @param array $totals Array containing subtotal, shipping_fee, discount_amount, total_price
     * @return Order
     * @throws \Exception
     */
    public function create(Customer $customer, Collection $items, array $totals): Order
    {
        try {
            return DB::transaction(function () use ($customer, $items, $totals) {
                // Create the order
                $order = Order::create([
                    'customer_id' => $customer->id,
                    'subtotal' => $totals['subtotal'],
                    'shipping_fee' => $totals['shipping_fee'],
                    'discount_amount' => $totals['discount_amount'] ?? 0.00,
                    'total_price' => $totals['total_price'],
                    'payment_method' => $totals['payment_method'],
                    'payment_status' => 'pending',
                    'order_status' => 'pending',
                    'notes' => $totals['notes'] ?? null,
                ]);

                // Create order items
                $this->createOrderItems($order, $items);

                Log::info('Order created successfully', [
                    'order_id' => $order->id,
                    'customer_id' => $customer->id,
                    'total_price' => $order->total_price,
                    'payment_method' => $order->payment_method,
                ]);

                return $order->fresh(['customer', 'items.product', 'items.variant']);
            });
        } catch (\Exception $e) {
            Log::error('Order creation failed', [
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Update order status with status transition logic.
     * Valid transitions: pending → confirmed → preparing → shipped → delivered
     * Can transition to cancelled from any status except delivered.
     *
     * @param Order $order
     * @param string $status
     * @return Order
     * @throws \InvalidArgumentException
     * @throws \Exception
     */
    public function updateStatus(Order $order, string $status): Order
    {
        // Validate status value
        $validStatuses = ['pending', 'confirmed', 'preparing', 'shipped', 'delivered', 'cancelled'];
        if (!in_array($status, $validStatuses)) {
            throw new \InvalidArgumentException("Invalid order status: {$status}");
        }

        // Prevent changing status of delivered orders
        if ($order->order_status === 'delivered' && $status !== 'delivered') {
            throw new \Exception('Cannot change status of delivered orders');
        }

        try {
            // Update order status using repository
            $updatedOrder = $this->orderRepository->updateStatus($order, $status);

            Log::info('Order status updated', [
                'order_id' => $order->id,
                'old_status' => $order->order_status,
                'new_status' => $status,
            ]);

            return $updatedOrder;
        } catch (\InvalidArgumentException | \Exception $e) {
            // Re-throw validation and business logic exceptions
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Order status update failed', [
                'order_id' => $order->id,
                'status' => $status,
                'error' => $e->getMessage(),
            ]);
            throw new \Exception('Failed to update order status: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Cancel an order and restore stock for all order items.
     *
     * @param Order $order
     * @return Order
     * @throws \Exception
     */
    public function cancel(Order $order): Order
    {
        // Prevent cancelling already delivered orders
        if ($order->order_status === 'delivered') {
            throw new \Exception('Cannot cancel delivered orders');
        }

        try {
            return DB::transaction(function () use ($order) {
                // Restore stock for all order items
                foreach ($order->items as $item) {
                    $this->stockService->incrementStock($item->variant_id, $item->quantity);

                    Log::info('Stock restored for cancelled order item', [
                        'order_id' => $order->id,
                        'variant_id' => $item->variant_id,
                        'quantity' => $item->quantity,
                    ]);
                }

                // Update order status to cancelled
                $order->update(['order_status' => 'cancelled']);

                Log::info('Order cancelled successfully', [
                    'order_id' => $order->id,
                ]);

                return $order->fresh(['customer', 'items.product', 'items.variant']);
            });
        } catch (\Exception $e) {
            // Re-throw business logic exceptions
            if ($e->getMessage() === 'Cannot cancel delivered orders') {
                throw $e;
            }

            Log::error('Order cancellation failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw new \Exception('Failed to cancel order: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Get all orders for a specific customer.
     *
     * @param Customer $customer
     * @return Collection
     */
    public function getCustomerOrders(Customer $customer): Collection
    {
        return $this->orderRepository->getByCustomer($customer->id);
    }

    /**
     * Track an order by order number and phone number.
     *
     * @param string $orderNumber
     * @param string $phone
     * @return Order|null
     */
    public function trackOrder(string $orderNumber, string $phone): ?Order
    {
        return $this->orderRepository->findByOrderNumberAndPhone($orderNumber, $phone);
    }

    /**
     * Create order items for an order from cart items.
     *
     * @param Order $order
     * @param Collection $cartItems
     * @return void
     */
    private function createOrderItems(Order $order, Collection $cartItems): void
    {
        foreach ($cartItems as $item) {
            $order->items()->create([
                'product_id' => $item['product_id'],
                'variant_id' => $item['variant_id'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
            ]);
        }
    }

    /**
     * Calculate estimated delivery date for an order.
     *
     * @param string $city
     * @return Carbon
     */
    private function calculateEstimatedDelivery(string $city): Carbon
    {
        return $this->shippingService->estimateDeliveryDate($city);
    }
}
