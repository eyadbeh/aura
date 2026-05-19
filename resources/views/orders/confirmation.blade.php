@extends('layouts.app')
@section('title', __('storefront.order_confirmed') . ' — AURA')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20 text-center">
    <div class="w-20 h-20 rounded-full mx-auto mb-6 flex items-center justify-center" style="background-color: rgba(34, 197, 94, 0.1);">
        <svg class="w-10 h-10 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
    </div>
    <h1 class="text-3xl font-bold mb-3" style="color: var(--text-primary);">{{ __('storefront.order_confirmed') }}</h1>
    <p class="text-sm mb-8" style="color: var(--text-muted);">{{ __('storefront.thank_you') }}</p>

    <div class="rounded-xl border p-6 mb-8" style="background-color: var(--card-bg); border-color: var(--card-border); text-align: start;">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <p style="color: var(--text-muted);">{{ __('storefront.order_number') }}</p>
                <p class="font-bold text-lg" style="color: var(--accent);">{{ $order->order_number }}</p>
            </div>
            <div>
                <p style="color: var(--text-muted);">{{ __('storefront.total') }}</p>
                <p class="font-bold text-lg" style="color: var(--text-primary);">{{ number_format($order->total_price, 2) }} {{ __('storefront.egp') }}</p>
            </div>
            <div>
                <p style="color: var(--text-muted);">{{ __('storefront.payment_method') }}</p>
                <p class="font-medium" style="color: var(--text-primary);">{{ strtoupper($order->payment_method) }}</p>
            </div>
            <div>
                <p style="color: var(--text-muted);">{{ __('storefront.estimated_delivery') }}</p>
                <p class="font-medium" style="color: var(--text-primary);">{{ $estimatedDelivery->format('M d, Y') }}</p>
            </div>
        </div>

        <div class="border-t mt-4 pt-4" style="border-color: var(--border-color);">
            <h3 class="text-sm font-semibold mb-3" style="color: var(--text-primary);">{{ __('storefront.order_details') }}</h3>
            @foreach($order->items as $item)
            <div class="flex justify-between text-sm py-1">
                <span style="color: var(--text-secondary);">{{ $item->product->name ?? 'Product' }} ({{ $item->variant->size ?? '' }}/{{ $item->variant->color ?? '' }}) × {{ $item->quantity }}</span>
                <span style="color: var(--text-primary);">{{ number_format($item->price * $item->quantity, 2) }} {{ __('storefront.egp') }}</span>
            </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <a href="{{ route('orders.track') }}" class="px-6 py-3 text-sm font-medium rounded-full border" style="border-color: var(--border-color); color: var(--text-secondary);">{{ __('storefront.track_order') }}</a>
        <a href="{{ route('products.index') }}" class="px-6 py-3 text-sm font-semibold text-white rounded-full" style="background-color: var(--accent);">{{ __('storefront.continue_shopping') }}</a>
    </div>
</div>
@endsection
