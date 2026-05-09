@extends('admin.layouts.app')
@section('page-title', 'Order ' . $order->order_number)

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.orders.index') }}" class="text-sm hover:opacity-80" style="color: var(--text-muted);">← Back to Orders</a>
        <span class="text-xs px-3 py-1 rounded-full font-semibold uppercase {{ $order->order_status === 'delivered' ? 'bg-green-500/10 text-green-500' : ($order->order_status === 'cancelled' ? 'bg-red-500/10 text-red-500' : 'bg-yellow-500/10 text-yellow-500') }}">{{ $order->order_status }}</span>
    </div>

    {{-- Status Update --}}
    <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold mb-3 uppercase tracking-wider" style="color: var(--text-primary);">Update Status</h2>
        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex gap-3">
            @csrf @method('PATCH')
            <select name="order_status" class="flex-1 px-3 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                @foreach(['pending','confirmed','preparing','shipped','delivered','cancelled'] as $s)
                <option value="{{ $s }}" {{ $order->order_status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 text-sm font-medium text-white rounded-lg" style="background-color: var(--accent);">Update</button>
        </form>
    </div>

    {{-- Order Info --}}
    <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
            <div><p style="color: var(--text-muted);">Order Number</p><p class="font-bold" style="color: var(--accent);">{{ $order->order_number }}</p></div>
            <div><p style="color: var(--text-muted);">Payment Method</p><p class="font-medium" style="color: var(--text-primary);">{{ strtoupper($order->payment_method) }}</p></div>
            <div><p style="color: var(--text-muted);">Payment Status</p><p class="font-medium {{ $order->payment_status === 'paid' ? 'text-green-500' : 'text-yellow-500' }}">{{ ucfirst($order->payment_status) }}</p></div>
            <div><p style="color: var(--text-muted);">Customer</p><p class="font-medium" style="color: var(--text-primary);">{{ $order->customer->full_name ?? 'N/A' }}</p></div>
            <div><p style="color: var(--text-muted);">Phone</p><p class="font-medium" style="color: var(--text-primary);">{{ $order->customer->phone ?? 'N/A' }}</p></div>
            <div><p style="color: var(--text-muted);">City</p><p class="font-medium" style="color: var(--text-primary);">{{ $order->customer->city ?? 'N/A' }}</p></div>
        </div>
        @if($order->customer?->address)
        <div class="mt-4 text-sm"><p style="color: var(--text-muted);">Address</p><p style="color: var(--text-primary);">{{ $order->customer->address }}</p></div>
        @endif
        @if($order->notes)
        <div class="mt-4 text-sm"><p style="color: var(--text-muted);">Notes</p><p style="color: var(--text-primary);">{{ $order->notes }}</p></div>
        @endif
    </div>

    {{-- Items --}}
    <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold mb-4 uppercase tracking-wider" style="color: var(--text-primary);">Order Items</h2>
        @foreach($order->items as $item)
        <div class="flex justify-between py-3 border-b last:border-0" style="border-color: var(--border-color);">
            <div>
                <p class="text-sm font-medium" style="color: var(--text-primary);">{{ $item->product->name ?? 'Deleted' }}</p>
                <p class="text-xs" style="color: var(--text-muted);">{{ $item->variant->size ?? '' }} / {{ $item->variant->color ?? '' }} × {{ $item->quantity }}</p>
            </div>
            <p class="text-sm font-bold" style="color: var(--text-primary);">{{ number_format($item->price * $item->quantity, 2) }} EGP</p>
        </div>
        @endforeach
        <div class="border-t pt-3 mt-3 space-y-1 text-sm" style="border-color: var(--border-color);">
            <div class="flex justify-between"><span style="color: var(--text-muted);">Subtotal</span><span style="color: var(--text-primary);">{{ number_format($order->subtotal, 2) }} EGP</span></div>
            <div class="flex justify-between"><span style="color: var(--text-muted);">Shipping</span><span style="color: var(--text-primary);">{{ number_format($order->shipping_fee, 2) }} EGP</span></div>
            @if($order->discount_amount > 0)<div class="flex justify-between"><span style="color: var(--text-muted);">Discount</span><span class="text-green-500">-{{ number_format($order->discount_amount, 2) }} EGP</span></div>@endif
            <div class="flex justify-between text-lg font-bold pt-2"><span style="color: var(--text-primary);">Total</span><span style="color: var(--accent);">{{ number_format($order->total_price, 2) }} EGP</span></div>
        </div>
    </div>
</div>
@endsection
