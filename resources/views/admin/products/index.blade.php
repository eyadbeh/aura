@extends('admin.layouts.app')
@section('page-title', 'Products')

@section('content')
<div class="flex items-center justify-between mb-6">
    <form method="GET" class="flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search products..." class="px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
        <button type="submit" class="px-4 py-2 text-sm font-medium text-white rounded-lg" style="background-color: var(--accent);">Search</button>
    </form>
    <a href="{{ route('admin.products.create') }}" class="px-4 py-2 text-sm font-medium text-white rounded-lg" style="background-color: var(--accent);">+ New Product</a>
</div>

<div class="rounded-xl border overflow-hidden" style="background-color: var(--card-bg); border-color: var(--card-border);">
    <table class="w-full text-sm">
        <thead><tr style="background-color: var(--bg-tertiary);">
            <th class="text-left px-4 py-3 font-medium" style="color: var(--text-muted);">Product</th>
            <th class="text-left px-4 py-3 font-medium hidden md:table-cell" style="color: var(--text-muted);">Category</th>
            <th class="text-left px-4 py-3 font-medium" style="color: var(--text-muted);">Price</th>
            <th class="text-left px-4 py-3 font-medium hidden sm:table-cell" style="color: var(--text-muted);">Variants</th>
            <th class="text-right px-4 py-3 font-medium" style="color: var(--text-muted);">Actions</th>
        </tr></thead>
        <tbody>
            @forelse($products as $product)
            <tr class="border-t" style="border-color: var(--border-color);">
                <td class="px-4 py-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg overflow-hidden flex-shrink-0" style="background-color: var(--bg-tertiary);">
                            @if($product->images->count()) <img src="{{ $product->images->first()->image_url }}" class="w-full h-full object-cover"> @endif
                        </div>
                        <div>
                            <p class="font-medium" style="color: var(--text-primary);">{{ $product->name }}</p>
                            @if($product->is_featured) <span class="text-xs px-1.5 py-0.5 rounded" style="background-color: var(--accent); color: white;">Featured</span> @endif
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3 hidden md:table-cell" style="color: var(--text-muted);">{{ $product->category->name ?? '—' }}</td>
                <td class="px-4 py-3 font-medium" style="color: var(--accent);">{{ number_format($product->price, 2) }}</td>
                <td class="px-4 py-3 hidden sm:table-cell" style="color: var(--text-muted);">{{ $product->variants->count() }}</td>
                <td class="px-4 py-3 text-right">
                    <div class="flex items-center justify-end gap-2">
                        <a href="{{ route('admin.products.edit', $product) }}" class="text-xs px-3 py-1.5 rounded-lg border" style="border-color: var(--border-color); color: var(--text-secondary);">Edit</a>
                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product?')">
                            @csrf @method('DELETE')
                            <button class="text-xs px-3 py-1.5 rounded-lg bg-red-500/10 text-red-500">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="px-4 py-8 text-center" style="color: var(--text-muted);">No products found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
