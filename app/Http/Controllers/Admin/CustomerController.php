<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Repositories\CustomerRepository;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(
        private CustomerRepository $customerRepository
    ) {}

    /**
     * Display customer listing.
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search']);
        $customers = $this->customerRepository->getFiltered($filters, 15);

        return view('admin.customers.index', compact('customers', 'filters'));
    }

    /**
     * Display customer details with order history.
     */
    public function show(Customer $customer)
    {
        $customer = $this->customerRepository->findWithDetails($customer->id);
        $totalSpent = $customer->totalSpent();

        return view('admin.customers.show', compact('customer', 'totalSpent'));
    }
}
