@extends('layouts.app')
@section('title', __('storefront.track_your_order') . ' — AURA')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20">
    <h1 class="text-3xl font-bold mb-2 text-center" style="color: var(--text-primary);">{{ __('storefront.track_your_order') }}</h1>
    <p class="text-sm text-center mb-8" style="color: var(--text-muted);">{{ __('storefront.enter_order_number') }}</p>

    @if($errors->has('tracking'))
    <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-500 text-sm">{{ $errors->first('tracking') }}</div>
    @endif

    <form method="POST" action="{{ route('orders.track.submit') }}" class="rounded-xl border p-6 mb-8" style="background-color: var(--card-bg); border-color: var(--card-border);">
        @csrf
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">{{ __('storefront.order_number_label') }}</label>
                <input type="text" name="order_number" value="{{ old('order_number') }}" required placeholder="ORD-000001" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">{{ __('storefront.phone_label') }}</label>
                <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="01xxxxxxxxx" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
            </div>
            <button type="submit" class="w-full py-3 text-sm font-semibold text-white rounded-lg" style="background-color: var(--accent);">{{ __('storefront.track') }}</button>
        </div>
    </form>

    @if(isset($order))
    <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <div class="flex justify-between items-start mb-6">
            <div>
                <p class="text-sm" style="color: var(--text-muted);">{{ __('storefront.order_number') }}</p>
                <p class="text-xl font-bold" style="color: var(--accent);">{{ $order->order_number }}</p>
            </div>
            <span class="px-3 py-1 text-xs font-semibold rounded-full uppercase {{ $order->order_status === 'delivered' ? 'bg-green-500/10 text-green-500' : ($order->order_status === 'cancelled' ? 'bg-red-500/10 text-red-500' : 'bg-yellow-500/10 text-yellow-500') }}">{{ __('storefront.status_' . $order->order_status) }}</span>
        </div>

        {{-- Status Timeline --}}
        @php
            $statuses = ['pending', 'confirmed', 'preparing', 'shipped', 'delivered'];
            $currentIndex = array_search($order->order_status, $statuses);
            if ($currentIndex === false) $currentIndex = -1;
        @endphp
        <div class="flex items-center justify-between mb-8 relative">
            @foreach($statuses as $i => $status)
            <div class="flex flex-col items-center relative z-10">
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold {{ $i <= $currentIndex ? 'text-white' : '' }}" style="{{ $i <= $currentIndex ? 'background-color: var(--accent);' : 'background-color: var(--bg-tertiary); color: var(--text-muted);' }}">{{ $i + 1 }}</div>
                <p class="text-[10px] mt-1" style="color: {{ $i <= $currentIndex ? 'var(--accent)' : 'var(--text-muted)' }};">{{ __('storefront.status_' . $status) }}</p>
            </div>
            @endforeach
        </div>

        <div class="grid grid-cols-2 gap-4 text-sm">
            <div><p style="color: var(--text-muted);">{{ __('storefront.payment_method') }}</p><p class="font-medium" style="color: var(--text-primary);">{{ strtoupper($order->payment_method) }}</p></div>
            <div><p style="color: var(--text-muted);">{{ __('storefront.estimated_delivery') }}</p><p class="font-medium" style="color: var(--text-primary);">{{ $estimatedDelivery->format('M d, Y') }}</p></div>
            <div><p style="color: var(--text-muted);">{{ __('storefront.total') }}</p><p class="font-bold" style="color: var(--accent);">{{ number_format($order->total_price, 2) }} {{ __('storefront.egp') }}</p></div>
        </div>
    </div>
    @endif
</div>
@endsection
