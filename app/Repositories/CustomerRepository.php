<?php

namespace App\Repositories;

use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CustomerRepository
{
    /**
     * Get all customers with optional search and pagination.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getFiltered(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Customer::query()
            ->withCount('orders')
            ->orderBy('created_at', 'desc');

        // Search by name or phone
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Find a customer by ID with relationships.
     *
     * @param int $id
     * @return Customer|null
     */
    public function findWithDetails(int $id): ?Customer
    {
        return Customer::with(['orders.items.product', 'orders.payment'])
            ->withCount('orders')
            ->find($id);
    }

    /**
     * Find a customer by phone number.
     *
     * @param string $phone
     * @return Customer|null
     */
    public function findByPhone(string $phone): ?Customer
    {
        return Customer::where('phone', $phone)->first();
    }

    /**
     * Create a new customer.
     *
     * @param array $data
     * @return Customer
     */
    public function create(array $data): Customer
    {
        return Customer::create($data);
    }

    /**
     * Find or create a customer by phone number.
     *
     * @param array $data
     * @return Customer
     */
    public function findOrCreate(array $data): Customer
    {
        $customer = $this->findByPhone($data['phone']);

        if ($customer) {
            // Update customer information if it has changed
            $customer->update([
                'full_name' => $data['full_name'],
                'city' => $data['city'],
                'address' => $data['address'],
            ]);
            return $customer;
        }

        return $this->create($data);
    }

    /**
     * Get customer count.
     *
     * @return int
     */
    public function getCount(): int
    {
        return Customer::count();
    }

    /**
     * Get customers with their order history.
     *
     * @param int $limit
     * @return Collection
     */
    public function getWithOrderHistory(int $limit = 50): Collection
    {
        return Customer::with(['orders' => function ($query) {
            $query->orderBy('created_at', 'desc');
        }])
            ->withCount('orders')
            ->orderByDesc('orders_count')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Get top customers by total spent.
     *
     * @param int $limit
     * @return Collection
     */
    public function getTopCustomers(int $limit = 10): Collection
    {
        return Customer::withCount('orders')
            ->with(['orders' => function ($query) {
                $query->where('payment_status', 'paid');
            }])
            ->get()
            ->map(function ($customer) {
                $customer->total_spent = $customer->totalSpent();
                return $customer;
            })
            ->sortByDesc('total_spent')
            ->take($limit);
    }
}
