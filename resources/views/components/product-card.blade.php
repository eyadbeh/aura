<a href="{{ route('products.show', $product->slug) }}" class="product-card group block rounded-2xl overflow-hidden" style="background-color: var(--card-bg); border: 1px solid var(--card-border);">
    <div class="aspect-square overflow-hidden relative" style="background-color: var(--bg-tertiary);">
        @if($product->images->count() > 0)
            <img src="{{ $product->images->first()->getThumbnail() }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" loading="lazy" onerror="this.src='/images/placeholder.jpg'">
        @else
            <div class="w-full h-full flex items-center justify-center" style="color: var(--text-muted);">
                <svg class="w-16 h-16 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
        @endif
        @if($product->is_featured)
            <span class="absolute top-3 {{ app()->getLocale() === 'ar' ? 'right-3' : 'left-3' }} px-3 py-1 text-xs font-semibold tracking-wider uppercase rounded-full text-white" style="background-color: var(--accent);">{{ $product->is_featured ? __('storefront.curated_selection') : '' }}</span>
        @endif
    </div>
    <div class="p-4">
        <h3 class="text-sm font-semibold truncate mb-1" style="color: var(--text-primary);">{{ $product->name }}</h3>
        @if($product->category)
            <p class="text-xs mb-2" style="color: var(--text-muted);">{{ $product->category->name }}</p>
        @endif
        <p class="text-lg font-bold" style="color: var(--accent);">{{ number_format($product->price, 2) }} {{ __('storefront.egp') }}</p>
    </div>
</a>
