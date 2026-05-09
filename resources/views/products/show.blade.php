@extends('layouts.app')
@section('title', $product->name . ' — AURA')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12" x-data="productDetail()">
    <nav class="mb-6 text-sm" style="color: var(--text-muted);">
        <a href="{{ route('home') }}">Home</a> <span class="mx-2">/</span>
        <a href="{{ route('products.index') }}">Shop</a> <span class="mx-2">/</span>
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
                <button @click="currentImage = '{{ $image->image_url }}'" class="aspect-square rounded-lg overflow-hidden border-2 transition-all" :style="currentImage === '{{ $image->image_url }}' ? 'border-color: var(--accent)' : 'border-color: var(--border-color)'">
                    <img src="{{ $image->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover" loading="lazy">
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
            <p class="text-3xl font-bold" style="color: var(--accent);">{{ number_format($product->price, 2) }} EGP</p>
            @if($product->description)
            <p class="text-sm leading-relaxed" style="color: var(--text-secondary);">{{ $product->description }}</p>
            @endif
            @if($product->material)
            <p class="text-sm" style="color: var(--text-muted);">Material: {{ $product->material }}</p>
            @endif

            @if($product->variants->count() > 0)
            <div>
                <h3 class="text-sm font-semibold mb-3 uppercase tracking-wider" style="color: var(--text-primary);">Size</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($product->variants->pluck('size')->unique() as $size)
                    <button @click="selectSize('{{ $size }}')" class="px-4 py-2 text-sm font-medium rounded-lg border transition-all" :style="selectedSize === '{{ $size }}' ? 'background-color: var(--accent); border-color: var(--accent); color: white;' : 'border-color: var(--border-color); color: var(--text-secondary);'">{{ $size }}</button>
                    @endforeach
                </div>
            </div>
            <div>
                <h3 class="text-sm font-semibold mb-3 uppercase tracking-wider" style="color: var(--text-primary);">Color</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($product->variants->pluck('color')->unique() as $color)
                    <button @click="selectColor('{{ $color }}')" class="px-4 py-2 text-sm font-medium rounded-lg border transition-all" :style="selectedColor === '{{ $color }}' ? 'background-color: var(--accent); border-color: var(--accent); color: white;' : 'border-color: var(--border-color); color: var(--text-secondary);'">{{ $color }}</button>
                    @endforeach
                </div>
            </div>
            <div x-show="selectedSize && selectedColor" class="text-sm font-medium" :style="stockQty > 0 ? 'color: #22c55e' : 'color: #ef4444'">
                <span x-text="stockQty > 0 ? 'In Stock (' + stockQty + ' available)' : 'Out of Stock'"></span>
            </div>
            @endif

            <button @click="addToCart()" :disabled="!canAdd" class="w-full py-4 text-sm font-semibold tracking-wider uppercase rounded-xl text-white transition-all disabled:opacity-50 disabled:cursor-not-allowed hover:shadow-lg hover:scale-[1.02]" style="background-color: var(--accent);">
                <span x-text="!selectedSize || !selectedColor ? 'Select Size & Color' : (stockQty <= 0 ? 'Out of Stock' : 'Add to Cart')"></span>
            </button>
        </div>
    </div>

    @if($relatedProducts->count() > 0)
    <section class="mt-16 md:mt-24">
        <h2 class="text-2xl font-bold mb-8" style="color: var(--text-primary);">You May Also Like</h2>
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
        currentImage: '{{ $product->images->first()?->image_url ?? "/images/placeholder.jpg" }}',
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
