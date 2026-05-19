@extends('layouts.app')
@section('title', __('storefront.search_results_for', ['query' => $query]) . ' — AURA')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    <div class="mb-8">
        <h1 class="text-3xl md:text-4xl font-bold mb-2" style="color: var(--text-primary);">{{ __('storefront.search_results') }}</h1>
        <p class="text-sm" style="color: var(--text-muted);">
            {{ $products->total() }} {{ __('storefront.results_for') }} "<span class="font-semibold" style="color: var(--accent);">{{ $query }}</span>"
        </p>
    </div>

    @if($products->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @foreach($products as $product)
                @include('components.product-card', ['product' => $product])
            @endforeach
        </div>

        <div class="mt-8">
            {{ $products->withQueryString()->links() }}
        </div>
    @else
        <div class="text-center py-20">
            <svg class="w-16 h-16 mx-auto mb-4 opacity-30" style="color: var(--text-muted);" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <h3 class="text-lg font-semibold mb-2" style="color: var(--text-primary);">{{ __('storefront.no_results') }}</h3>
            <p class="text-sm mb-6" style="color: var(--text-muted);">{{ __('storefront.try_different_search') }}</p>
            <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 px-6 py-3 text-sm font-semibold text-white rounded-full transition-all duration-300 hover:scale-105" style="background-color: var(--accent);">{{ __('storefront.browse_all') }}</a>
        </div>
    @endif
</div>
@endsection
