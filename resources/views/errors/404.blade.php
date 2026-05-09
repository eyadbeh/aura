@extends('layouts.app')
@section('title', '404 — Page Not Found')
@section('content')
<div class="max-w-md mx-auto px-4 py-20 text-center">
    <p class="text-8xl font-black mb-4" style="color: var(--accent);">404</p>
    <h1 class="text-2xl font-bold mb-3" style="color: var(--text-primary);">Page Not Found</h1>
    <p class="text-sm mb-8" style="color: var(--text-muted);">The page you're looking for doesn't exist or has been moved.</p>
    <a href="{{ route('home') }}" class="inline-flex px-6 py-3 text-sm font-semibold text-white rounded-full" style="background-color: var(--accent);">Go Home</a>
</div>
@endsection
