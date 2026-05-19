@extends('layouts.app')
@section('title', $product->name . ' — AURA')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12" x-data="productDetail()">
    <nav class="mb-6 text-sm" style="color: var(--text-muted);">
        <a href="{{ route('home') }}">{{ __('storefront.home') }}</a> <span class="mx-2">/</span>
        <a href="{{ route('products.index') }}">{{ __('storefront.shop') }}</a> <span class="mx-2">/</span>
        <span style="color: var(--text-primary);">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 lg:gap-12">
        {{-- Images --}}
        <div class="space-y-4">
            <div class="product-zoom-container aspect-square rounded-2xl overflow-hidden" style="background-color: var(--bg-tertiary);">
                <img :src="currentImage" alt="{{ $product->name }}" class="w-full h-full object-cover" onerror="this.src='/images/placeholder.jpg'">
            </div>
            @if($product->images->count() > 1)
            <div class="grid grid-cols-4 gap-3">
                @foreach($product->images as $image)
                <button @click="currentImage = @js($image->getMedium())" class="aspect-square rounded-lg overflow-hidden border-2 transition-all" :style="currentImage === @js($image->getMedium()) ? 'border-color: var(--accent)' : 'border-color: var(--border-color)'">
                    <img src="{{ $image->getThumbnail() }}" alt="{{ $product->name }}" class="w-full h-full object-cover" loading="lazy">
                </button>
                @endforeach
            </div>
            @endif
        </div>

        {{-- Info --}}
        <div class="space-y-6">
            @if($product->category)
            <p class="text-sm tracking-[0.2em] uppercase font-medium" style="color: var(--accent);">{{ $product->category->name }}</p>
            @endif
            <h1 class="text-3xl md:text-4xl font-bold" style="color: var(--text-primary);">{{ $product->name }}</h1>
            <p class="text-3xl font-bold" style="color: var(--accent);">{{ number_format($product->price, 2) }} {{ __('storefront.egp') }}</p>
            @if($product->description)
            <p class="text-sm leading-relaxed" style="color: var(--text-secondary);">{{ $product->description }}</p>
            @endif
            @if($product->material)
            <p class="text-sm" style="color: var(--text-muted);">{{ __('storefront.material') }}: {{ $product->material }}</p>
            @endif

            @if($product->variants->count() > 0)
            <div>
                <h3 class="text-sm font-semibold mb-3 uppercase tracking-wider" style="color: var(--text-primary);">{{ __('storefront.size') }}</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($product->variants->pluck('size')->unique() as $size)
                    <button @click="selectSize(@js($size))" class="px-4 py-2 text-sm font-medium rounded-lg border transition-all" :style="selectedSize === @js($size) ? 'background-color: var(--accent); border-color: var(--accent); color: white;' : 'border-color: var(--border-color); color: var(--text-secondary);'">{{ $size }}</button>
                    @endforeach
                </div>
            </div>
            <div>
                <h3 class="text-sm font-semibold mb-3 uppercase tracking-wider" style="color: var(--text-primary);">{{ __('storefront.color') }}</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($product->variants->pluck('color')->unique() as $color)
                    <button @click="selectColor(@js($color))" class="px-4 py-2 text-sm font-medium rounded-lg border transition-all" :style="selectedColor === @js($color) ? 'background-color: var(--accent); border-color: var(--accent); color: white;' : 'border-color: var(--border-color); color: var(--text-secondary);'">{{ $color }}</button>
                    @endforeach
                </div>
            </div>
            <div x-show="selectedSize && selectedColor" class="text-sm font-medium" :style="stockQty > 0 ? 'color: #22c55e' : 'color: #ef4444'">
                <span x-text="stockQty > 0 ? '{{ __('storefront.in_stock') }} (' + stockQty + ')' : '{{ __('storefront.out_of_stock') }}'"></span>
            </div>
            @endif

            <button @click="addToCart()" :disabled="!canAdd" class="w-full py-4 text-sm font-semibold tracking-wider uppercase rounded-xl text-white transition-all disabled:opacity-50 disabled:cursor-not-allowed hover:shadow-lg hover:scale-[1.02]" style="background-color: var(--accent);">
                <span x-text="!selectedSize || !selectedColor ? '{{ __('storefront.select_variant') }}' : (stockQty <= 0 ? '{{ __('storefront.out_of_stock') }}' : '{{ __('storefront.add_to_cart') }}')"></span>
            </button>
        </div>
    </div>

    @if($relatedProducts->count() > 0)
    <section class="mt-16 md:mt-24">
        <h2 class="text-2xl font-bold mb-8" style="color: var(--text-primary);">{{ __('storefront.related_products') }}</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($relatedProducts as $related)
                @include('components.product-card', ['product' => $related])
            @endforeach
        </div>
    </section>
    @endif
</div>
@push('scripts')
<script>
function productDetail() {
    const variants = @json($product->variants);
    return {
        currentImage: @js($product->images->first()?->getMedium() ?? '/images/placeholder.jpg'),
        selectedSize: null, selectedColor: null, stockQty: 0,
        get canAdd() { return this.selectedSize && this.selectedColor && this.stockQty > 0; },
        get variant() { return variants.find(v => v.size === this.selectedSize && v.color === this.selectedColor); },
        selectSize(s) { this.selectedSize = s; this.updateStock(); },
        selectColor(c) { this.selectedColor = c; this.updateStock(); },
        updateStock() { if (this.selectedSize && this.selectedColor) { const v = this.variant; this.stockQty = v ? v.stock : 0; } },
        async addToCart() {
            if (!this.canAdd) return;
            const res = await fetch('{{ route("cart.add") }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }, body: JSON.stringify({ variant_id: this.variant.id, quantity: 1 }) });
            const data = await res.json();
            if (data.success) { showToast(data.message); updateCartBadge(data.cartCount); } else { showToast(data.message, 'error'); }
        }
    };
}
</script>
@endpush
@endsection
