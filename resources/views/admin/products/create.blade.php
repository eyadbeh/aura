@extends('admin.layouts.app')
@section('page-title', 'Create Product')

@section('content')
<form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" class="max-w-3xl">
    @csrf
    <div class="rounded-xl border p-6 space-y-5 mb-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-lg font-semibold" style="color: var(--text-primary);">Product Details</h2>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Name</label><input type="text" name="name" value="{{ old('name') }}" required class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Description</label><textarea name="description" rows="4" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">{{ old('description') }}</textarea></div>
        <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Price (EGP)</label><input type="number" name="price" value="{{ old('price') }}" step="0.01" min="0" required class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('price')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
            <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Material</label><input type="text" name="material" value="{{ old('material') }}" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('material')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Category</label><select name="category_id" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"><option value="">None</option>@foreach($categories as $cat)<option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>@endforeach</select></div>
            <div class="flex items-end"><label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }} class="accent-amber-600"><span class="text-sm" style="color: var(--text-secondary);">Featured Product</span></label></div>
        </div>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Images</label><input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="text-sm" style="color: var(--text-secondary);"></div>
    </div>
    <button type="submit" class="px-6 py-3 text-sm font-semibold text-white rounded-lg" style="background-color: var(--accent);">Create Product</button>
</form>
@endsection
