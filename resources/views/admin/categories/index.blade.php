@extends('admin.layouts.app')
@section('page-title', 'Categories')

@section('content')
<div class="max-w-2xl space-y-6">
    {{-- Add Category --}}
    <form method="POST" action="{{ route('admin.categories.store') }}" class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        @csrf
        <h2 class="text-sm font-semibold mb-3 uppercase tracking-wider" style="color: var(--text-primary);">Add Category</h2>
        <div class="flex gap-3">
            <input type="text" name="name" required placeholder="Category name" class="flex-1 px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
            <button type="submit" class="px-4 py-2 text-sm font-medium text-white rounded-lg" style="background-color: var(--accent);">Add</button>
        </div>
    </form>

    {{-- Categories List --}}
    <div class="rounded-xl border" style="background-color: var(--card-bg); border-color: var(--card-border);">
        @forelse($categories as $category)
        <div class="flex items-center justify-between px-6 py-4 border-b last:border-0" style="border-color: var(--border-color);">
            <div>
                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="flex items-center gap-3" x-data="{ editing: false }">
                    @csrf @method('PATCH')
                    <span x-show="!editing" @click="editing = true" class="text-sm font-medium cursor-pointer" style="color: var(--text-primary);">{{ $category->name }}</span>
                    <input x-show="editing" type="text" name="name" value="{{ $category->name }}" @keydown.enter="$el.form.submit()" @keydown.escape="editing = false" class="px-2 py-1 rounded border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                    <span class="text-xs px-2 py-0.5 rounded-full" style="background-color: var(--bg-tertiary); color: var(--text-muted);">{{ $category->products_count }} products</span>
                </form>
            </div>
            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category? Products will become uncategorized.')">
                @csrf @method('DELETE')
                <button class="text-xs text-red-500 hover:text-red-400">Delete</button>
            </form>
        </div>
        @empty
        <p class="px-6 py-8 text-center text-sm" style="color: var(--text-muted);">No categories yet.</p>
        @endforelse
    </div>
</div>
@endsection
