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

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Recent Orders --}}
    <div class="rounded-xl border p-5" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold mb-4 uppercase tracking-wider" style="color: var(--text-primary);">Recent Orders</h2>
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
                    <img src="{{ $product->images->first()->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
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
@endsection
