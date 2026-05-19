@extends('layouts.app')
@section('title', __('storefront.your_cart') . ' — AURA')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12" x-data="cartPage()">
    <h1 class="text-3xl font-bold mb-8" style="color: var(--text-primary);">{{ __('storefront.your_cart') }}</h1>

    @if(session('error'))
    <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-500 text-sm">{{ session('error') }}</div>
    @endif

    @if($items->count() > 0)
    <div class="space-y-4 mb-8">
        @foreach($items as $index => $item)
        <div class="flex gap-4 p-4 rounded-xl border" style="background-color: var(--card-bg); border-color: var(--card-border);" id="cart-item-{{ $item['variant_id'] }}">
            <div class="w-20 h-20 rounded-lg overflow-hidden flex-shrink-0" style="background-color: var(--bg-tertiary);">
                <img src="{{ $item['image'] }}" alt="{{ $item['product_name'] }}" class="w-full h-full object-cover" onerror="this.src='/images/placeholder.jpg'" loading="lazy">
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="text-sm font-semibold truncate" style="color: var(--text-primary);">{{ $item['product_name'] }}</h3>
                <p class="text-xs mt-1" style="color: var(--text-muted);">{{ $item['size'] }} / {{ $item['color'] }}</p>
                <p class="text-sm font-bold mt-1" style="color: var(--accent);">{{ number_format($item['price'], 2) }} {{ __('storefront.egp') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="updateQty({{ $item['variant_id'] }}, {{ $item['quantity'] - 1 }})" class="w-8 h-8 flex items-center justify-center rounded-lg border text-sm" style="border-color: var(--border-color); color: var(--text-secondary);">−</button>
                <span class="w-8 text-center text-sm font-medium" style="color: var(--text-primary);">{{ $item['quantity'] }}</span>
                <button onclick="updateQty({{ $item['variant_id'] }}, {{ $item['quantity'] + 1 }})" class="w-8 h-8 flex items-center justify-center rounded-lg border text-sm" style="border-color: var(--border-color); color: var(--text-secondary);">+</button>
            </div>
            <div class="flex flex-col items-end justify-between">
                <button onclick="removeItem({{ $item['variant_id'] }})" class="text-red-500 hover:text-red-700 transition p-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
                <p class="text-sm font-bold" style="color: var(--text-primary);">{{ number_format($item['price'] * $item['quantity'], 2) }} {{ __('storefront.egp') }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Summary --}}
    <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <div class="flex items-center justify-between mb-4">
            <span class="text-sm" style="color: var(--text-secondary);">{{ __('storefront.subtotal') }}</span>
            <span class="text-lg font-bold" style="color: var(--text-primary);" id="cart-total">{{ number_format($total, 2) }} {{ __('storefront.egp') }}</span>
        </div>
        <p class="text-xs mb-6" style="color: var(--text-muted);">{{ __('storefront.shipping') }} — {{ __('storefront.checkout') }}</p>
        <div class="flex flex-col sm:flex-row gap-3">
            <a href="{{ route('products.index') }}" class="flex-1 py-3 text-sm font-medium text-center rounded-xl border transition" style="border-color: var(--border-color); color: var(--text-secondary);">{{ __('storefront.continue_shopping') }}</a>
            <a href="{{ route('checkout.show') }}" class="flex-1 py-3 text-sm font-semibold text-center text-white rounded-xl transition hover:shadow-lg" style="background-color: var(--accent);">{{ __('storefront.proceed_to_checkout') }}</a>
        </div>
    </div>
    @else
    <div class="text-center py-20">
        <svg class="w-20 h-20 mx-auto mb-4 opacity-30" style="color: var(--text-muted);" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
        <h3 class="text-lg font-semibold mb-2" style="color: var(--text-primary);">{{ __('storefront.cart_empty') }}</h3>
        <p class="text-sm mb-4" style="color: var(--text-muted);">{{ __('storefront.cart_empty_desc') }}</p>
        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 px-6 py-3 mt-4 text-sm font-medium text-white rounded-full" style="background-color: var(--accent);">{{ __('storefront.start_shopping') }}</a>
    </div>
    @endif
</div>

@push('scripts')
<script>
function cartPage() { return {}; }
async function updateQty(variantId, qty) {
    const res = await fetch(`/cart/${variantId}`, { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }, body: JSON.stringify({ quantity: qty }) });
    const data = await res.json();
    if (data.success) { updateCartBadge(data.cartCount); location.reload(); }
}
async function removeItem(variantId) {
    const res = await fetch(`/cart/${variantId}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' } });
    const data = await res.json();
    if (data.success) { showToast(data.message); updateCartBadge(data.cartCount); location.reload(); }
}
</script>
@endpush
@endsection
