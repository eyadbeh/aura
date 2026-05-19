@extends('layouts.app')
@section('title', __('storefront.page_not_found') . ' — AURA')
@section('content')
<div class="max-w-7xl mx-auto px-4 py-24 text-center">
    <h1 class="text-6xl font-bold mb-4" style="color: var(--accent);">404</h1>
    <p class="text-lg mb-8" style="color: var(--text-secondary);">{{ __('storefront.page_not_found_desc') }}</p>
    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 px-6 py-3 text-sm font-semibold text-white rounded-full" style="background-color: var(--accent);">{{ __('storefront.go_home') }}</a>
</div>
@endsection
