<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(
        private OrderRepository $orderRepository,
        private ProductRepository $productRepository,
        private StockService $stockService
    ) {}

    /**
     * Display the admin dashboard with analytics.
     */
    public function index(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));

        // Key metrics
        $totalRevenue = Order::where('payment_status', 'paid')
            ->sum('total_price');
        $totalOrders = Order::count();
        $totalCustomers = Customer::count();
        $averageOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // Best-selling products
        $bestSellers = Product::with(['images'])
            ->select('products.*')
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) as total_sold')
            ->leftJoin('order_items', 'products.id', '=', 'order_items.product_id')
            ->groupBy('products.id')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        // Recent orders
        $recentOrders = $this->orderRepository->getRecent(10);

        // Low stock alerts
        $lowStockVariants = $this->stockService->getLowStockVariants(5);

        // Revenue chart data
        $revenueChart = Order::where('payment_status', 'paid')
            ->whereBetween(DB::raw('DATE(created_at)'), [$dateFrom, $dateTo])
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(total_price) as revenue'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get();

        return view('admin.dashboard', compact(
            'totalRevenue', 'totalOrders', 'totalCustomers', 'averageOrderValue',
            'bestSellers', 'recentOrders', 'lowStockVariants', 'revenueChart',
            'dateFrom', 'dateTo'
        ));
    }
}
