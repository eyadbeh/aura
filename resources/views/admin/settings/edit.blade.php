@extends('admin.layouts.app')
@section('page-title', 'Settings')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-2xl space-y-6">
    @csrf @method('PUT')

    @if(session('success'))
    <div class="p-4 rounded-xl bg-green-500/10 border border-green-500/20 text-green-500 text-sm">{{ session('success') }}</div>
    @endif

    <div class="rounded-xl border p-6 space-y-4" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold uppercase tracking-wider" style="color: var(--text-primary);">Contact Information</h2>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Phone</label><input type="tel" name="contact_phone" value="{{ $settings['contact_phone'] }}" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('contact_phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Email</label><input type="email" name="contact_email" value="{{ $settings['contact_email'] }}" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">@error('contact_email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror</div>
    </div>

    <div class="rounded-xl border p-6 space-y-4" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold uppercase tracking-wider" style="color: var(--text-primary);">Social Media</h2>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Facebook URL</label><input type="url" name="facebook_url" value="{{ $settings['facebook_url'] }}" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Instagram URL</label><input type="url" name="instagram_url" value="{{ $settings['instagram_url'] }}" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
        <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">TikTok URL</label><input type="url" name="tiktok_url" value="{{ $settings['tiktok_url'] }}" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"></div>
    </div>

    <div class="rounded-xl border p-6 space-y-4" style="background-color: var(--card-bg); border-color: var(--card-border);">
        <h2 class="text-sm font-semibold uppercase tracking-wider" style="color: var(--text-primary);">Shipping</h2>
        <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Default Shipping Fee (EGP)</label><input type="number" name="shipping_fee" value="{{ $settings['shipping_fee'] }}" step="0.01" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"><p class="text-xs mt-1" style="color: var(--text-muted);">Applied to cities without a specific fee.</p></div>
            <div><label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Free Shipping Threshold (EGP)</label><input type="number" name="free_shipping_threshold" value="{{ $settings['free_shipping_threshold'] }}" step="0.01" class="w-full px-4 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);"><p class="text-xs mt-1" style="color: var(--text-muted);">Free shipping when subtotal ≥ this amount.</p></div>
        </div>
    </div>

    {{-- City-Specific Shipping Fees --}}
    <div class="rounded-xl border p-6 space-y-4" style="background-color: var(--card-bg); border-color: var(--card-border);" x-data="cityFees()">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold uppercase tracking-wider" style="color: var(--text-primary);">City-Specific Shipping Fees</h2>
            <button type="button" @click="addRow()" class="px-3 py-1.5 text-xs font-medium rounded-lg text-white" style="background-color: var(--accent);">+ Add City</button>
        </div>
        <p class="text-xs" style="color: var(--text-muted);">Set custom shipping fees for specific cities. Cities without a custom fee will use the default fee above.</p>

        <div class="space-y-3">
            <template x-for="(row, index) in rows" :key="index">
                <div class="flex gap-3 items-start">
                    <div class="flex-1">
                        <select :name="'city_fees[' + index + ']'" x-model="row.city" class="w-full px-3 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                            <option value="">Select City</option>
                            @foreach($cities as $city)
                            <option value="{{ $city }}">{{ $city }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-32">
                        <input type="number" :name="'city_costs[' + index + ']'" x-model="row.cost" step="0.01" min="0" placeholder="Fee (EGP)" class="w-full px-3 py-2 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                    </div>
                    <button type="button" @click="removeRow(index)" class="p-2 rounded-lg text-red-500 hover:bg-red-500/10 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </template>
        </div>

        <div x-show="rows.length === 0" class="text-center py-4">
            <p class="text-xs" style="color: var(--text-muted);">No city-specific fees configured. All cities use the default shipping fee.</p>
        </div>
    </div>

    <button type="submit" class="px-6 py-3 text-sm font-semibold text-white rounded-lg" style="background-color: var(--accent);">Save Settings</button>
</form>

@push('scripts')
<script>
function cityFees() {
    return {
        rows: @json(collect($cityShippingFees)->map(fn($cost, $city) => ['city' => $city, 'cost' => $cost])->values()),
        addRow() {
            this.rows.push({ city: '', cost: '' });
        },
        removeRow(index) {
            this.rows.splice(index, 1);
        }
    };
}
</script>
@endpush
@endsection
