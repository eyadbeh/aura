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

        // Key metrics — All time
        $totalRevenue = Order::where('payment_status', 'paid')->sum('total_price');
        $totalOrders = Order::count();
        $totalCustomers = Customer::count();
        $averageOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // Period-based revenue
        $revenueToday = Order::where('payment_status', 'paid')
            ->whereDate('created_at', today())
            ->sum('total_price');

        $revenueThisWeek = Order::where('payment_status', 'paid')
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->sum('total_price');

        $revenueThisMonth = Order::where('payment_status', 'paid')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total_price');

        // Order counts
        $ordersToday = Order::whereDate('created_at', today())->count();
        $pendingOrders = Order::where('order_status', 'pending')->count();
        $newCustomersThisMonth = Customer::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        // Order status distribution
        $orderStatusDistribution = Order::select('order_status', DB::raw('count(*) as count'))
            ->groupBy('order_status')
            ->pluck('count', 'order_status')
            ->toArray();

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

        // Revenue chart data (last 30 days) — fill all dates including zeros
        $revenueRaw = Order::where('payment_status', 'paid')
            ->whereBetween(DB::raw('DATE(created_at)'), [$dateFrom, $dateTo])
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(total_price) as revenue'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('revenue', 'date')
            ->toArray();

        $ordersRaw = Order::whereBetween(DB::raw('DATE(created_at)'), [$dateFrom, $dateTo])
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('count', 'date')
            ->toArray();

        // Build complete 30-day arrays with zeros for missing dates
        $revenueChart = [];
        $ordersTrend = [];
        $period = new \DatePeriod(
            new \DateTime($dateFrom),
            new \DateInterval('P1D'),
            (new \DateTime($dateTo))->modify('+1 day')
        );
        foreach ($period as $day) {
            $d = $day->format('Y-m-d');
            $revenueChart[] = ['date' => $d, 'revenue' => (float) ($revenueRaw[$d] ?? 0)];
            $ordersTrend[] = ['date' => $d, 'count' => (int) ($ordersRaw[$d] ?? 0)];
        }

        // Active visitors (from cache-based tracker)
        $activeVisitorsData = $this->getActiveVisitors();

        return view('admin.dashboard', compact(
            'totalRevenue', 'totalOrders', 'totalCustomers', 'averageOrderValue',
            'revenueToday', 'revenueThisWeek', 'revenueThisMonth',
            'ordersToday', 'pendingOrders', 'newCustomersThisMonth',
            'orderStatusDistribution',
            'bestSellers', 'recentOrders', 'lowStockVariants',
            'revenueChart', 'ordersTrend',
            'dateFrom', 'dateTo',
            'activeVisitorsData'
        ));
    }

    /**
     * API endpoint for polling active visitors (AJAX).
     */
    public function activeVisitors()
    {
        return response()->json($this->getActiveVisitors());
    }

    /**
     * Gather active visitor data from the cache.
     */
    private function getActiveVisitors(): array
    {
        $activeSessionIds = \Illuminate\Support\Facades\Cache::get('active_visitors', []);

        // Clean up expired (older than 5 minutes)
        $cutoff = now()->subMinutes(5)->timestamp;
        $activeSessionIds = array_filter($activeSessionIds, fn($ts) => $ts > $cutoff);

        $visitors = [];
        foreach ($activeSessionIds as $sessionId => $timestamp) {
            $data = \Illuminate\Support\Facades\Cache::get("visitor:{$sessionId}");
            if ($data) {
                $visitors[] = [
                    'page' => $data['page'] ?? '/',
                    'time_ago' => now()->diffForHumans(\Carbon\Carbon::createFromTimestamp($data['timestamp']), true) . ' ago',
                ];
            }
        }

        return [
            'count' => count($visitors),
            'visitors' => $visitors,
        ];
    }
}
