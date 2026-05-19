@extends('layouts.app')

@section('title', 'AURA — Premium T-Shirts')
@section('meta_description', 'Discover AURA premium t-shirts. Luxury quality, modern designs. Shop featured collections and new arrivals.')

@section('content')
{{-- Hero Section --}}
<section class="relative overflow-hidden" x-data>
    <div class="hero-gradient dark:hero-gradient" :class="darkMode ? 'hero-gradient' : 'hero-gradient-light'">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                {{-- Left: Text Content --}}
                <div class="fade-in">
                    <p class="text-sm tracking-[0.3em] uppercase mb-4 font-medium" style="color: var(--accent);">{{ __('storefront.premium_collection') }}</p>
                    <h1 class="text-4xl md:text-5xl lg:text-7xl font-bold leading-tight mb-6" style="color: var(--text-primary);">
                        {{ __('storefront.wear_your') }} <br>
                        <span style="color: var(--accent);">{{ __('storefront.confidence') }}</span>
                    </h1>
                    <p class="text-lg md:text-xl mb-8 max-w-lg" style="color: var(--text-secondary);">
                        {{ __('storefront.hero_description') }}
                    </p>
                    <div class="flex flex-wrap gap-4">
                        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 px-8 py-3 text-sm font-semibold tracking-wider uppercase text-white rounded-full transition-all duration-300 hover:scale-105 hover:shadow-lg" style="background-color: var(--accent);">
                            {{ __('storefront.shop_now') }}
                            <svg class="w-4 h-4 {{ app()->getLocale() === 'ar' ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </a>
                        <a href="{{ route('orders.track') }}" class="inline-flex items-center gap-2 px-8 py-3 text-sm font-semibold tracking-wider uppercase rounded-full border transition-all duration-300 hover:scale-105" style="color: var(--text-secondary); border-color: var(--border-color);">
                            {{ __('storefront.track_order') }}
                        </a>
                    </div>
                </div>

                {{-- Right: Hero Image --}}
                <div class="hidden md:flex justify-center items-end fade-in" style="animation-delay: 0.3s;">
                    <img src="{{ asset('home.png') }}" alt="AURA Premium T-Shirt" class="max-h-[520px] w-auto object-contain drop-shadow-2xl" style="animation: heroFloat 4s ease-in-out infinite;" loading="lazy">
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Featured Products --}}
@if($featured->count() > 0)
<section class="py-16 md:py-24" style="background-color: var(--bg-primary);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <p class="text-sm tracking-[0.3em] uppercase mb-2 font-medium" style="color: var(--accent);">{{ __('storefront.curated_selection') }}</p>
            <h2 class="text-3xl md:text-4xl font-bold" style="color: var(--text-primary);">{{ __('storefront.featured_products') }}</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($featured as $product)
                @include('components.product-card', ['product' => $product])
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- New Arrivals --}}
@if($newArrivals->count() > 0)
<section class="py-16 md:py-24" style="background-color: var(--bg-secondary);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <p class="text-sm tracking-[0.3em] uppercase mb-2 font-medium" style="color: var(--accent);">{{ __('storefront.just_dropped') }}</p>
            <h2 class="text-3xl md:text-4xl font-bold" style="color: var(--text-primary);">{{ __('storefront.new_arrivals') }}</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($newArrivals as $product)
                @include('components.product-card', ['product' => $product])
            @endforeach
        </div>
        <div class="text-center mt-12">
            <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 px-8 py-3 text-sm font-semibold tracking-wider uppercase rounded-full border transition-all duration-300 hover:scale-105" style="color: var(--text-secondary); border-color: var(--border-color);">
                {{ __('storefront.view_all_products') }}
                <svg class="w-4 h-4 {{ app()->getLocale() === 'ar' ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
            </a>
        </div>
    </div>
</section>
@endif
@endsection
