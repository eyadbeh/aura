@extends('admin.layouts.app')
@section('page-title', 'Edit: ' . $product->name)

@section('content')
<div class="max-w-3xl space-y-6">
    {{-- Product Details --}}
    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="rounded-xl border p-6 space-y-5" style="background-color: var(--card-bg); border-color: var(--card-border);">
            <h2 class="text-lg font-semibold" style="color: var(--text-primary);">Product Details</h2>
            <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Name</label><input type="text" name="name" value="{{ old('name', $product->name) }}" required class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
            <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Description</label><textarea name="description" rows="4" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">{{ old('description', $product->description) }}</textarea></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Price (EGP)</label><input type="number" name="price" value="{{ old('price', $product->price) }}" step="0.01" min="0" required class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('price')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Material</label><input type="text" name="material" value="{{ old('material', $product->material) }}" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Category</label><select name="category_id" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"><option value="">None</option>@foreach($categories as $cat)<option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>@endforeach</select></div>
                <div class="flex items-end"><label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }} class="accent-amber-600"><span class="text-sm" style="color: var(--text-secondary);">Featured</span></label></div>
            </div>
            <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Add More Images</label><input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="text-sm" style="color: var(--text-secondary);"></div>
            <button type="submit" class="px-6 py-3 text-sm font-semibold text-white rounded-lg" style="background-color: var(--accent);">Update Product</button>
        </div>
    </form>

    {{-- Current Images --}}
    @if($product->images->count())
    <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-lg font-semibold mb-4" style="color: var(--text-primary);">Images ({{ $product->images->count() }})</h2>
        <div class="grid grid-cols-4 gap-3">
            @foreach($product->images as $image)
            <div class="relative group aspect-square rounded-lg overflow-hidden" style="background-color: var(--bg-tertiary);">
                <img src="{{ $image->image_url }}" class="w-full h-full object-cover">
                <form method="POST" action="{{ route('admin.products.images.remove', $image) }}" class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition" onsubmit="return confirm('Delete?')">
                    @csrf @method('DELETE')
                    <button class="w-7 h-7 rounded-full bg-red-500 text-white text-xs flex items-center justify-center">✕</button>
                </form>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Variants --}}
    <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-lg font-semibold mb-4" style="color: var(--text-primary);">Variants ({{ $product->variants->count() }})</h2>
        @if($product->variants->count())
        <div class="space-y-3 mb-6">
            @foreach($product->variants as $variant)
            <div class="flex items-center justify-between py-2 border-b" style="border-color: var(--border-color);">
                <div>
                    <span class="text-sm font-medium" style="color: var(--text-primary);">{{ $variant->size }} / {{ $variant->color }}</span>
                    <span class="text-xs ml-2 {{ $variant->stock < 5 ? 'text-red-500' : '' }}" style="{{ $variant->stock >= 5 ? 'color: var(--text-muted);' : '' }}">{{ $variant->stock }} in stock</span>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('admin.products.variants.update', $variant) }}" class="flex gap-2">
                        @csrf @method('PATCH')
                        <input type="number" name="stock" value="{{ $variant->stock }}" min="0" class="w-20 px-2 py-1 rounded border text-sm text-center" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                        <button class="text-xs px-2 py-1 rounded bg-blue-500/10 text-blue-500">Save</button>
                    </form>
                    <form method="POST" action="{{ route('admin.products.variants.delete', $variant) }}" onsubmit="return confirm('Delete variant?')">
                        @csrf @method('DELETE')
                        <button class="text-xs px-2 py-1 rounded bg-red-500/10 text-red-500">Del</button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
        @endif
        <form method="POST" action="{{ route('admin.products.variants.add', $product) }}" class="flex flex-wrap gap-3 items-end">
            @csrf
            <div><label class="block text-xs mb-1" style="color: var(--text-muted);">Size</label><select name="size" required class="px-3 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@foreach(['XS','S','M','L','XL','XXL'] as $s)<option>{{ $s }}</option>@endforeach</select></div>
            <div><label class="block text-xs mb-1" style="color: var(--text-muted);">Color</label><input type="text" name="color" required placeholder="e.g. Black" class="px-3 py-2 rounded-lg border text-sm w-28" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
            <div><label class="block text-xs mb-1" style="color: var(--text-muted);">Stock</label><input type="number" name="stock" value="0" min="0" required class="px-3 py-2 rounded-lg border text-sm w-20" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
            <button type="submit" class="px-4 py-2 text-sm font-medium text-white rounded-lg" style="background-color: var(--accent);">Add Variant</button>
        </form>
    </div>
</div>
@endsection
