@extends('admin.layouts.app')
@section('page-title', 'Orders')

@section('content')
<form method="GET" class="flex flex-wrap gap-3 mb-6">
    <select name="order_status" class="px-3 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"><option value="">All Statuses</option>@foreach(['pending','confirmed','preparing','shipped','delivered','cancelled'] as $s)<option value="{{ $s }}" {{ ($filters['order_status'] ?? '') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>@endforeach</select>
    <select name="payment_status" class="px-3 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"><option value="">All Payments</option>@foreach(['pending','paid'] as $s)<option value="{{ $s }}" {{ ($filters['payment_status'] ?? '') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>@endforeach</select>
    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Order # or phone" class="px-3 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
    <button type="submit" class="px-4 py-2 text-sm font-medium text-white rounded-lg" style="background-color: var(--accent);">Filter</button>
    <a href="{{ route('admin.orders.index') }}" class="px-4 py-2 text-sm rounded-lg border" style="border-color: var(--border-color); color: var(--text-secondary);">Clear</a>
</form>

<div class="rounded-xl border overflow-hidden" style="background-color: var(--card-bg); border-color: var(--card-border);">
    <table class="w-full text-sm">
        <thead><tr style="background-color: var(--bg-tertiary);">
            <th class="text-left px-4 py-3 font-medium" style="color: var(--text-muted);">Order</th>
            <th class="text-left px-4 py-3 font-medium hidden md:table-cell" style="color: var(--text-muted);">Customer</th>
            <th class="text-left px-4 py-3 font-medium" style="color: var(--text-muted);">Total</th>
            <th class="text-left px-4 py-3 font-medium hidden sm:table-cell" style="color: var(--text-muted);">Payment</th>
            <th class="text-left px-4 py-3 font-medium" style="color: var(--text-muted);">Status</th>
            <th class="text-right px-4 py-3 font-medium" style="color: var(--text-muted);">Date</th>
        </tr></thead>
        <tbody>
            @forelse($orders as $order)
            <tr class="border-t cursor-pointer hover:opacity-80" style="border-color: var(--border-color);" onclick="window.location='{{ route('admin.orders.show', $order) }}'">
                <td class="px-4 py-3 font-medium" style="color: var(--accent);">{{ $order->order_number }}</td>
                <td class="px-4 py-3 hidden md:table-cell" style="color: var(--text-secondary);">{{ $order->customer->full_name ?? 'N/A' }}</td>
                <td class="px-4 py-3 font-medium" style="color: var(--text-primary);">{{ number_format($order->total_price, 2) }}</td>
                <td class="px-4 py-3 hidden sm:table-cell"><span class="text-xs px-2 py-0.5 rounded-full {{ $order->payment_status === 'paid' ? 'bg-green-500/10 text-green-500' : 'bg-yellow-500/10 text-yellow-500' }}">{{ ucfirst($order->payment_status) }}</span></td>
                <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full capitalize {{ $order->order_status === 'delivered' ? 'bg-green-500/10 text-green-500' : ($order->order_status === 'cancelled' ? 'bg-red-500/10 text-red-500' : 'bg-yellow-500/10 text-yellow-500') }}">{{ $order->order_status }}</span></td>
                <td class="px-4 py-3 text-right text-xs" style="color: var(--text-muted);">{{ $order->created_at?->format('M d, Y') }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="px-4 py-8 text-center" style="color: var(--text-muted);">No orders found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $orders->withQueryString()->links() }}</div>
@endsection
