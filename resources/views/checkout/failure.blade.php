@extends('layouts.app')
@section('title', __('storefront.payment_failed') . ' — AURA')
@section('content')
<div class="max-w-md mx-auto px-4 py-20 text-center">
    <div class="w-20 h-20 rounded-full mx-auto mb-6 flex items-center justify-center bg-red-500/10">
        <svg class="w-10 h-10 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
    </div>
    <h1 class="text-2xl font-bold mb-3" style="color: var(--text-primary);">{{ __('storefront.payment_failed') }}</h1>
    <p class="text-sm mb-8" style="color: var(--text-muted);">{{ __('storefront.payment_failed_desc') }}</p>
    <div class="flex flex-col gap-3">
        <a href="{{ route('checkout.show') }}" class="px-6 py-3 text-sm font-semibold text-white rounded-full" style="background-color: var(--accent);">{{ __('storefront.try_again') }}</a>
        <a href="{{ route('cart.index') }}" class="px-6 py-3 text-sm font-medium rounded-full border" style="border-color: var(--border-color); color: var(--text-secondary);">{{ __('storefront.back_to_cart') }}</a>
    </div>
</div>
@endsection
