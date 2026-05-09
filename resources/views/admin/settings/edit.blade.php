@extends('admin.layouts.app')
@section('page-title', 'Settings')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-2xl space-y-6">
    @csrf @method('PUT')

    <div class="rounded-xl border p-6 space-y-4" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold uppercase tracking-wider" style="color: var(--text-primary);">Contact Information</h2>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Phone</label><input type="tel" name="contact_phone" value="{{ $settings['contact_phone'] }}" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('contact_phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Email</label><input type="email" name="contact_email" value="{{ $settings['contact_email'] }}" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('contact_email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
    </div>

    <div class="rounded-xl border p-6 space-y-4" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold uppercase tracking-wider" style="color: var(--text-primary);">Social Media</h2>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Facebook URL</label><input type="url" name="facebook_url" value="{{ $settings['facebook_url'] }}" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Instagram URL</label><input type="url" name="instagram_url" value="{{ $settings['instagram_url'] }}" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Twitter URL</label><input type="url" name="twitter_url" value="{{ $settings['twitter_url'] }}" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
    </div>

    <div class="rounded-xl border p-6 space-y-4" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold uppercase tracking-wider" style="color: var(--text-primary);">Shipping</h2>
        <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Shipping Fee (EGP)</label><input type="number" name="shipping_fee" value="{{ $settings['shipping_fee'] }}" step="0.01" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
            <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Free Shipping Threshold (EGP)</label><input type="number" name="free_shipping_threshold" value="{{ $settings['free_shipping_threshold'] }}" step="0.01" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
        </div>
    </div>

    <button type="submit" class="px-6 py-3 text-sm font-semibold text-white rounded-lg" style="background-color: var(--accent);">Save Settings</button>
</form>
@endsection
