@extends('layouts.app')
@section('title', __('storefront.shop_collection') . ' — AURA')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    <div class="mb-8">
        <h1 class="text-3xl md:text-4xl font-bold mb-2" style="color: var(--text-primary);">{{ __('storefront.shop_collection') }}</h1>
        <p class="text-sm" style="color: var(--text-muted);">{{ __('storefront.products_found', ['count' => $products->total()]) }}</p>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
        {{-- Filters Sidebar --}}
        <aside class="lg:w-64 flex-shrink-0" x-data="{ showFilters: false }">
            <button @click="showFilters = !showFilters" class="lg:hidden w-full flex items-center justify-between p-3 rounded-lg border mb-4" style="border-color: var(--border-color); color: var(--text-primary);">
                <span class="text-sm font-medium">{{ __('storefront.filters') }}</span>
                <svg class="w-5 h-5 transition-transform" :class="showFilters ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <form method="GET" action="{{ route('products.index') }}" class="space-y-6" :class="showFilters ? 'block' : 'hidden lg:block'">
                {{-- Size Filter --}}
                <div>
                    <h3 class="text-sm font-semibold mb-3 uppercase tracking-wider" style="color: var(--text-primary);">{{ __('storefront.size') }}</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach($sizes as $size)
                            <label class="cursor-pointer">
                                <input type="radio" name="size" value="{{ $size }}" class="sr-only peer" {{ ($filters['size'] ?? '') === $size ? 'checked' : '' }}>
                                <span class="inline-flex items-center justify-center w-10 h-10 text-xs font-medium rounded-lg border transition-all peer-checked:text-white" style="border-color: var(--border-color); color: var(--text-secondary);" :style="'{{ ($filters['size'] ?? '') === $size ? 'background-color: var(--accent); border-color: var(--accent); color: white;' : '' }}'">{{ $size }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Color Filter --}}
                @if($colors->count() > 0)
                <div>
                    <h3 class="text-sm font-semibold mb-3 uppercase tracking-wider" style="color: var(--text-primary);">{{ __('storefront.color') }}</h3>
                    <select name="color" class="w-full px-3 py-2 text-sm rounded-lg border" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                        <option value="">{{ __('storefront.all_colors') }}</option>
                        @foreach($colors as $color)
                            <option value="{{ $color }}" {{ ($filters['color'] ?? '') === $color ? 'selected' : '' }}>{{ $color }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                {{-- Price Range --}}
                <div>
                    <h3 class="text-sm font-semibold mb-3 uppercase tracking-wider" style="color: var(--text-primary);">{{ __('storefront.price_range') }}</h3>
                    <div class="flex gap-2">
                        <input type="number" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="{{ __('storefront.min') }}" class="w-full px-3 py-2 text-sm rounded-lg border" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                        <input type="number" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="{{ __('storefront.max') }}" class="w-full px-3 py-2 text-sm rounded-lg border" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                    </div>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 text-sm font-medium text-white rounded-lg transition" style="background-color: var(--accent);">{{ __('storefront.apply') }}</button>
                    <a href="{{ route('products.index') }}" class="flex-1 px-4 py-2 text-sm font-medium text-center rounded-lg border transition" style="border-color: var(--border-color); color: var(--text-secondary);">{{ __('storefront.clear') }}</a>
                </div>
            </form>
        </aside>

        {{-- Products Grid --}}
        <div class="flex-1">
            @if($products->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                    @foreach($products as $product)
                        @include('components.product-card', ['product' => $product])
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $products->withQueryString()->links() }}
                </div>
            @else
                <div class="text-center py-20">
                    <svg class="w-16 h-16 mx-auto mb-4 opacity-30" style="color: var(--text-muted);" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <h3 class="text-lg font-semibold mb-2" style="color: var(--text-primary);">{{ __('storefront.no_products') }}</h3>
                    <p class="text-sm" style="color: var(--text-muted);">{{ __('storefront.try_adjusting_filters') }}</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
