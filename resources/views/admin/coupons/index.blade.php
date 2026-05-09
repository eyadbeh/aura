@extends('admin.layouts.app')
@section('page-title', 'Coupons')

@section('content')
<div class="max-w-3xl space-y-6">
    {{-- Add Coupon --}}
    <form method="POST" action="{{ route('admin.coupons.store') }}" class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
        @csrf
        <h2 class="text-sm font-semibold mb-3 uppercase tracking-wider" style="color: var(--text-primary);">Create Coupon</h2>
        <div class="grid grid-cols-3 gap-3">
            <div><input type="text" name="code" required placeholder="CODE" class="w-full px-3 py-2 rounded-lg border text-sm uppercase" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('code')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
            <div><input type="number" name="discount_percent" required placeholder="Discount %" min="1" max="100" class="w-full px-3 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('discount_percent')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
            <div><input type="date" name="expires_at" class="w-full px-3 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
        </div>
        <button type="submit" class="mt-3 px-4 py-2 text-sm font-medium text-white rounded-lg" style="background-color: var(--accent);">Create</button>
    </form>

    {{-- Coupons List --}}
    <div class="rounded-xl border" style="background-color: var(--card-bg); border-color: var(--card-border);">
        @forelse($coupons as $coupon)
        <div class="flex items-center justify-between px-6 py-4 border-b last:border-0" style="border-color: var(--border-color);">
            <div>
                <p class="text-sm font-mono font-bold tracking-wider" style="color: var(--accent);">{{ $coupon->code }}</p>
                <p class="text-xs" style="color: var(--text-muted);">{{ $coupon->discount_percent }}% off · {{ $coupon->expires_at ? 'Expires ' . $coupon->expires_at->format('M d, Y') : 'No expiry' }}</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('admin.coupons.toggle', $coupon) }}">@csrf @method('PATCH')
                    <button class="text-xs px-3 py-1 rounded-full {{ $coupon->is_active ? 'bg-green-500/10 text-green-500' : 'bg-red-500/10 text-red-500' }}">{{ $coupon->is_active ? 'Active' : 'Inactive' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')
                    <button class="text-xs text-red-500">Delete</button>
                </form>
            </div>
        </div>
        @empty
        <p class="px-6 py-8 text-center text-sm" style="color: var(--text-muted);">No coupons yet.</p>
        @endforelse
    </div>
    <div>{{ $coupons->links() }}</div>
</div>
@endsection
