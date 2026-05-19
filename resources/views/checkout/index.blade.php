@extends('layouts.app')
@section('title', __('storefront.checkout') . ' — AURA')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12"
     x-data="checkoutPage()"
     x-init="updateShipping()">
    <h1 class="text-3xl font-bold mb-8" style="color: var(--text-primary);">{{ __('storefront.checkout') }}</h1>

    @if($errors->has('checkout'))
    <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-500 text-sm">{{ $errors->first('checkout') }}</div>
    @endif

    <form method="POST" action="{{ route('checkout.store') }}">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {{-- Form --}}
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
                    <h2 class="text-lg font-semibold mb-4" style="color: var(--text-primary);">{{ __('storefront.shipping_information') }}</h2>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">{{ __('storefront.full_name') }}</label>
                            <input type="text" name="fullName" value="{{ old('fullName') }}" required class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                            @error('fullName')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">{{ __('storefront.phone') }}</label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" required class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);" placeholder="01xxxxxxxxx">
                            @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">{{ __('storefront.city') }}</label>
                            <select name="city" required x-model="selectedCity" @change="updateShipping()" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                                <option value="">{{ __('storefront.select_city') }}</option>
                                @foreach($cities as $city)
                                <option value="{{ $city }}" {{ old('city') === $city ? 'selected' : '' }}>{{ $city }}</option>
                                @endforeach
                            </select>
                            @error('city')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">{{ __('storefront.address') }}</label>
                            <textarea name="address" required rows="3" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">{{ old('address') }}</textarea>
                            @error('address')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">{{ __('storefront.notes') }}</label>
                            <textarea name="notes" rows="2" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);" placeholder="{{ __('storefront.notes_placeholder') }}">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
                    <h2 class="text-lg font-semibold mb-4" style="color: var(--text-primary);">{{ __('storefront.payment_method') }}</h2>
                    <label class="flex items-center gap-3 p-4 rounded-lg border cursor-pointer" style="border-color: var(--accent);">
                        <input type="radio" name="paymentMethod" value="cod" checked class="accent-amber-600">
                        <div>
                            <p class="text-sm font-medium" style="color: var(--text-primary);">{{ __('storefront.cash_on_delivery') }}</p>
                        </div>
                    </label>
                </div>

                {{-- Discount Code --}}
                <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);" x-data="{ showCoupon: {{ old('discountCode') ? 'true' : 'false' }} }">
                    <button type="button" @click="showCoupon = !showCoupon" class="flex items-center gap-2 text-sm font-medium w-full" style="color: var(--accent);">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/></svg>
                        {{ __('storefront.have_coupon') }}
                        <svg class="w-4 h-4 transition-transform ms-auto" :class="showCoupon ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="showCoupon" x-transition.duration.200ms class="mt-4">
                        <div class="flex gap-2">
                            <input type="text" name="discountCode" value="{{ old('discountCode') }}" class="flex-1 px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);" placeholder="{{ __('storefront.enter_coupon') }}" maxlength="20">
                        </div>
                        @error('discountCode')<p class="text-red-500 text-xs mt-2">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- Order Summary --}}
            <div>
                <div class="rounded-xl border p-6 sticky top-24" style="background-color: var(--card-bg); border-color: var(--card-border);">
                    <h2 class="text-lg font-semibold mb-4" style="color: var(--text-primary);">{{ __('storefront.order_summary') }}</h2>
                    <div class="space-y-3 mb-4">
                        @foreach($items as $item)
                        <div class="flex justify-between text-sm">
                            <span style="color: var(--text-secondary);">{{ Str::limit($item['product_name'], 20) }} × {{ $item['quantity'] }}</span>
                            <span style="color: var(--text-primary);">{{ number_format($item['price'] * $item['quantity'], 2) }}</span>
                        </div>
                        @endforeach
                    </div>
                    <div class="border-t pt-3 space-y-2" style="border-color: var(--border-color);">
                        <div class="flex justify-between text-sm">
                            <span style="color: var(--text-secondary);">{{ __('storefront.subtotal') }}</span>
                            <span style="color: var(--text-primary);">{{ number_format($subtotal, 2) }} {{ __('storefront.egp') }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span style="color: var(--text-secondary);">{{ __('storefront.shipping') }}</span>
                            <span :style="'color: ' + (shippingFee == 0 ? '#22c55e' : 'var(--text-primary)')">
                                <template x-if="shippingFee == 0">
                                    <span>{{ __('storefront.free') }}</span>
                                </template>
                                <template x-if="shippingFee > 0">
                                    <span x-text="shippingFee.toFixed(2) + ' {{ __('storefront.egp') }}'"></span>
                                </template>
                            </span>
                        </div>
                        <div class="flex justify-between text-lg font-bold pt-2 border-t" style="border-color: var(--border-color);">
                            <span style="color: var(--text-primary);">{{ __('storefront.total') }}</span>
                            <span style="color: var(--accent);" x-text="totalPrice.toFixed(2) + ' {{ __('storefront.egp') }}'"></span>
                        </div>
                    </div>
                    <button type="submit" class="w-full mt-6 py-4 text-sm font-semibold tracking-wider uppercase text-white rounded-xl transition hover:shadow-lg hover:scale-[1.02]" style="background-color: var(--accent);">{{ __('storefront.place_order') }}</button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function checkoutPage() {
    return {
        selectedCity: '{{ old('city', '') }}',
        subtotal: {{ $subtotal }},
        defaultFee: {{ $defaultShippingFee }},
        threshold: {{ $freeShippingThreshold }},
        cityFees: @json($cityShippingFees),
        shippingFee: {{ $shippingFee }},
        get totalPrice() {
            return this.subtotal + this.shippingFee;
        },
        updateShipping() {
            if (this.subtotal >= this.threshold) {
                this.shippingFee = 0;
                return;
            }
            if (this.selectedCity && this.cityFees[this.selectedCity] !== undefined) {
                this.shippingFee = parseFloat(this.cityFees[this.selectedCity]);
            } else {
                this.shippingFee = this.defaultFee;
            }
        }
    };
}
</script>
@endsection
