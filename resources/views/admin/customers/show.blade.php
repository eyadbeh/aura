@extends('admin.layouts.app')
@section('page-title', $customer->full_name)

@section('content')
<div class="max-w-3xl space-y-6">
    <a href="{{ route('admin.customers.index') }}" class="text-sm hover:opacity-80" style="color: var(--text-muted);">← Back</a>

    <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
            <div><p style="color: var(--text-muted);">Name</p><p class="font-medium" style="color: var(--text-primary);">{{ $customer->full_name }}</p></div>
            <div><p style="color: var(--text-muted);">Phone</p><p class="font-medium" style="color: var(--text-primary);">{{ $customer->phone }}</p></div>
            <div><p style="color: var(--text-muted);">City</p><p class="font-medium" style="color: var(--text-primary);">{{ $customer->city }}</p></div>
            <div><p style="color: var(--text-muted);">Total Orders</p><p class="font-bold" style="color: var(--accent);">{{ $customer->orders_count }}</p></div>
            <div><p style="color: var(--text-muted);">Total Spent</p><p class="font-bold" style="color: var(--accent);">{{ number_format($totalSpent, 2) }} EGP</p></div>
            <div><p style="color: var(--text-muted);">Joined</p><p class="font-medium" style="color: var(--text-primary);">{{ $customer->created_at?->format('M d, Y') }}</p></div>
        </div>
        @if($customer->address)<div class="mt-4 text-sm"><p style="color: var(--text-muted);">Address</p><p style="color: var(--text-primary);">{{ $customer->address }}</p></div>@endif
    </div>

    <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold mb-4 uppercase tracking-wider" style="color: var(--text-primary);">Order History</h2>
        @forelse($customer->orders as $order)
        <a href="{{ route('admin.orders.show', $order) }}" class="flex justify-between py-3 border-b last:border-0 hover:opacity-80" style="border-color: var(--border-color);">
            <div>
                <p class="text-sm font-medium" style="color: var(--accent);">{{ $order->order_number }}</p>
                <p class="text-xs" style="color: var(--text-muted);">{{ $order->created_at?->format('M d, Y') }}</p>
            </div>
            <div class="text-right">
                <p class="text-sm font-bold" style="color: var(--text-primary);">{{ number_format($order->total_price, 2) }} EGP</p>
                <span class="text-xs capitalize {{ $order->order_status === 'delivered' ? 'text-green-500' : ($order->order_status === 'cancelled' ? 'text-red-500' : 'text-yellow-500') }}">{{ $order->order_status }}</span>
            </div>
        </a>
        @empty
        <p class="text-sm" style="color: var(--text-muted);">No orders yet.</p>
        @endforelse
    </div>
</div>
@endsection
