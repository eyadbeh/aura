@extends('admin.layouts.app')
@section('page-title', 'Dashboard')

@section('content')
{{-- Stats Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    @foreach([
        ['Total Revenue', number_format($totalRevenue, 2) . ' EGP', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['Total Orders', $totalOrders, 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['Total Customers', $totalCustomers, 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        ['Avg Order Value', number_format($averageOrderValue, 2) . ' EGP', 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'],
    ] as [$label, $value, $icon])
    <div class="rounded-xl border p-5" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center" style="background-color: var(--bg-tertiary);">
                <svg class="w-5 h-5" style="color: var(--accent);" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/></svg>
            </div>
            <p class="text-xs font-medium uppercase tracking-wider" style="color: var(--text-muted);">{{ $label }}</p>
        </div>
        <p class="text-2xl font-bold" style="color: var(--text-primary);">{{ $value }}</p>
    </div>
    @endforeach
</div>

{{-- Period Revenue + Quick Stats --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
    @foreach([
        ['Revenue Today', number_format($revenueToday, 2) . ' EGP'],
        ['Revenue This Week', number_format($revenueThisWeek, 2) . ' EGP'],
        ['Revenue This Month', number_format($revenueThisMonth, 2) . ' EGP'],
        ['Orders Today', $ordersToday],
        ['Pending Orders', $pendingOrders],
    ] as [$label, $value])
    <div class="rounded-xl border p-4" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <p class="text-[10px] font-medium uppercase tracking-wider mb-1" style="color: var(--text-muted);">{{ $label }}</p>
        <p class="text-lg font-bold" style="color: var(--text-primary);">{{ $value }}</p>
    </div>
    @endforeach
</div>

{{-- Live Visitors Widget --}}
<div class="mb-8 rounded-xl border p-5" style="background-color: var(--card-bg); border-color: var(--card-border);"
     x-data="liveVisitors()" x-init="startPolling()">
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-3">
            <div class="relative">
                <div class="w-3 h-3 rounded-full bg-green-500"></div>
                <div class="absolute inset-0 w-3 h-3 rounded-full bg-green-500 animate-ping opacity-75"></div>
            </div>
            <h2 class="text-sm font-semibold uppercase tracking-wider" style="color: var(--text-primary);">Live Visitors</h2>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-2xl font-bold" style="color: var(--accent);" x-text="count"></span>
            <span class="text-xs" style="color: var(--text-muted);">online now</span>
        </div>
    </div>
    <div x-show="visitors.length > 0" class="space-y-2 max-h-48 overflow-y-auto">
        <template x-for="(v, i) in visitors" :key="i">
            <div class="flex items-center justify-between py-2 px-3 rounded-lg text-xs" style="background-color: var(--bg-secondary);">
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-green-400"></div>
                    <span style="color: var(--text-primary);">/<span x-text="v.page"></span></span>
                </div>
                <span style="color: var(--text-muted);" x-text="v.time_ago"></span>
            </div>
        </template>
    </div>
    <div x-show="visitors.length === 0" class="text-center py-3">
        <p class="text-xs" style="color: var(--text-muted);">No active visitors at the moment.</p>
    </div>
</div>

{{-- Charts Row --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    {{-- Revenue Chart --}}
    <div class="rounded-xl border p-5 lg:col-span-2" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold mb-4 uppercase tracking-wider" style="color: var(--text-primary);">Revenue Trend (Last 30 Days)</h2>
        <div style="position: relative; height: 280px;">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>

    {{-- Order Status Distribution --}}
    <div class="rounded-xl border p-5" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold mb-4 uppercase tracking-wider" style="color: var(--text-primary);">Order Status</h2>
        <div style="position: relative; height: 220px;">
            <canvas id="statusChart"></canvas>
        </div>
        <div class="mt-4 space-y-2">
            @php
                $statusColors = ['pending' => '#eab308', 'confirmed' => '#3b82f6', 'preparing' => '#8b5cf6', 'shipped' => '#06b6d4', 'delivered' => '#22c55e', 'cancelled' => '#ef4444'];
            @endphp
            @foreach($orderStatusDistribution as $status => $count)
            <div class="flex items-center justify-between text-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $statusColors[$status] ?? '#9ca3af' }};"></span>
                    <span class="capitalize" style="color: var(--text-secondary);">{{ $status }}</span>
                </div>
                <span class="font-medium" style="color: var(--text-primary);">{{ $count }}</span>
            </div>
            @endforeach
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Recent Orders --}}
    <div class="rounded-xl border p-5" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-semibold uppercase tracking-wider" style="color: var(--text-primary);">Recent Orders</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-xs font-medium hover:underline" style="color: var(--accent);">View All</a>
        </div>
        <div class="space-y-3">
            @forelse($recentOrders as $order)
            <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between py-2 border-b last:border-0 hover:opacity-80 transition" style="border-color: var(--border-color);">
                <div>
                    <p class="text-sm font-medium" style="color: var(--text-primary);">{{ $order->order_number }}</p>
                    <p class="text-xs" style="color: var(--text-muted);">{{ $order->customer->full_name ?? 'N/A' }} · {{ $order->created_at?->diffForHumans() }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-bold" style="color: var(--accent);">{{ number_format($order->total_price, 2) }}</p>
                    <span class="text-xs capitalize px-2 py-0.5 rounded-full {{ $order->order_status === 'delivered' ? 'bg-green-500/10 text-green-500' : ($order->order_status === 'cancelled' ? 'bg-red-500/10 text-red-500' : 'bg-yellow-500/10 text-yellow-500') }}">{{ $order->order_status }}</span>
                </div>
            </a>
            @empty
            <p class="text-sm" style="color: var(--text-muted);">No orders yet.</p>
            @endforelse
        </div>
    </div>

    {{-- Low Stock Alerts --}}
    <div class="rounded-xl border p-5" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold mb-4 uppercase tracking-wider" style="color: var(--text-primary);">Low Stock Alerts</h2>
        <div class="space-y-3">
            @forelse($lowStockVariants as $variant)
            <div class="flex items-center justify-between py-2 border-b last:border-0" style="border-color: var(--border-color);">
                <div>
                    <p class="text-sm font-medium" style="color: var(--text-primary);">{{ $variant->product->name ?? 'N/A' }}</p>
                    <p class="text-xs" style="color: var(--text-muted);">{{ $variant->size }} / {{ $variant->color }}</p>
                </div>
                <span class="text-sm font-bold {{ $variant->stock == 0 ? 'text-red-500' : 'text-yellow-500' }}">{{ $variant->stock }} left</span>
            </div>
            @empty
            <p class="text-sm" style="color: var(--text-muted);">All stock levels are healthy.</p>
            @endforelse
        </div>
    </div>

    {{-- Best Sellers --}}
    <div class="rounded-xl border p-5 lg:col-span-2" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold mb-4 uppercase tracking-wider" style="color: var(--text-primary);">Best Sellers</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @forelse($bestSellers as $product)
            <div class="text-center">
                <div class="aspect-square rounded-lg overflow-hidden mb-2" style="background-color: var(--bg-tertiary);">
                    @if($product->images->count() > 0)
                    <img src="{{ $product->images->first()->getThumbnail() }}" alt="{{ $product->name }}" class="w-full h-full object-cover" loading="lazy">
                    @endif
                </div>
                <p class="text-xs font-medium truncate" style="color: var(--text-primary);">{{ $product->name }}</p>
                <p class="text-xs" style="color: var(--accent);">{{ $product->total_sold ?? 0 }} sold</p>
            </div>
            @empty
            <p class="text-sm col-span-5" style="color: var(--text-muted);">No sales data yet.</p>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
    const textColor = isDark ? '#9ca3af' : '#6b7280';
    const accentColor = '#d4a853';

    // Revenue Chart
    const revenueData = @json($revenueChart);
    const revenueLabels = revenueData.map(d => {
        const dt = new Date(d.date + 'T00:00:00');
        return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    new Chart(document.getElementById('revenueChart'), {
        type: 'line',
        data: {
            labels: revenueLabels,
            datasets: [{
                label: 'Revenue (EGP)',
                data: revenueData.map(d => d.revenue),
                borderColor: accentColor,
                backgroundColor: accentColor + '20',
                fill: true,
                tension: 0.4,
                pointRadius: 2,
                pointHoverRadius: 5,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { color: gridColor }, ticks: { color: textColor, maxTicksLimit: 7, font: { size: 10 } } },
                y: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 10 } }, beginAtZero: true }
            }
        }
    });

    // Status Donut Chart
    const statusData = @json($orderStatusDistribution);
    const statusColors = { pending: '#eab308', confirmed: '#3b82f6', preparing: '#8b5cf6', shipped: '#06b6d4', delivered: '#22c55e', cancelled: '#ef4444' };
    const labels = Object.keys(statusData);
    const values = Object.values(statusData);
    const colors = labels.map(l => statusColors[l] || '#9ca3af');

    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: labels.map(l => l.charAt(0).toUpperCase() + l.slice(1)),
            datasets: [{ data: values, backgroundColor: colors, borderWidth: 0 }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: { legend: { display: false } }
        }
    });
});

function liveVisitors() {
    return {
        count: {{ $activeVisitorsData['count'] }},
        visitors: @json($activeVisitorsData['visitors']),
        startPolling() {
            setInterval(() => this.fetch(), 1000); // Poll every 1 second
        },
        async fetch() {
            try {
                const res = await window.fetch('{{ route("admin.dashboard.visitors") }}', {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN }
                });
                if (res.ok) {
                    const data = await res.json();
                    this.count = data.count;
                    this.visitors = data.visitors;
                }
            } catch (e) {}
        }
    };
}
</script>
@endpush
@endsection
