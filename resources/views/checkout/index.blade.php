@extends('layouts.app')
@section('title', 'Checkout — AURA')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    <h1 class="text-3xl font-bold mb-8" style="color: var(--text-primary);">Checkout</h1>

    @if($errors->has('checkout'))
    <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-500 text-sm">{{ $errors->first('checkout') }}</div>
    @endif

    <form method="POST" action="{{ route('checkout.store') }}">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {{-- Form --}}
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
                    <h2 class="text-lg font-semibold mb-4" style="color: var(--text-primary);">Shipping Information</h2>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Full Name</label>
                            <input type="text" name="fullName" value="{{ old('fullName') }}" required class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);" placeholder="Enter your full name">
                            @error('fullName')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Phone Number</label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" required class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);" placeholder="01xxxxxxxxx">
                            @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">City</label>
                            <select name="city" required class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
                                <option value="">Select city</option>
                                @foreach($cities as $city)
                                <option value="{{ $city }}" {{ old('city') === $city ? 'selected' : '' }}>{{ $city }}</option>
                                @endforeach
                            </select>
                            @error('city')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Address</label>
                            <textarea name="address" required rows="3" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);" placeholder="Full delivery address">{{ old('address') }}</textarea>
                            @error('address')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color: var(--text-secondary);">Notes (Optional)</label>
                            <textarea name="notes" rows="2" class="w-full px-4 py-3 rounded-lg border text-sm" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border p-6" style="background-color: var(--card-bg); border-color: var(--card-border);">
                    <h2 class="text-lg font-semibold mb-4" style="color: var(--text-primary);">Payment Method</h2>
                    <label class="flex items-center gap-3 p-4 rounded-lg border cursor-pointer" style="border-color: var(--accent);">
                        <input type="radio" name="paymentMethod" value="cod" checked class="accent-amber-600">
                        <div>
                            <p class="text-sm font-medium" style="color: var(--text-primary);">Cash on Delivery</p>
                            <p class="text-xs" style="color: var(--text-muted);">Pay when you receive your order</p>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Order Summary --}}
            <div>
                <div class="rounded-xl border p-6 sticky top-24" style="background-color: var(--card-bg); border-color: var(--card-border);">
                    <h2 class="text-lg font-semibold mb-4" style="color: var(--text-primary);">Order Summary</h2>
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
                            <span style="color: var(--text-secondary);">Subtotal</span>
                            <span style="color: var(--text-primary);">{{ number_format($subtotal, 2) }} EGP</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span style="color: var(--text-secondary);">Shipping</span>
                            <span style="color: {{ $shippingFee == 0 ? '#22c55e' : 'var(--text-primary)' }};">{{ $shippingFee == 0 ? 'FREE' : number_format($shippingFee, 2) . ' EGP' }}</span>
                        </div>
                        <div class="flex justify-between text-lg font-bold pt-2 border-t" style="border-color: var(--border-color);">
                            <span style="color: var(--text-primary);">Total</span>
                            <span style="color: var(--accent);">{{ number_format($total, 2) }} EGP</span>
                        </div>
                    </div>
                    <button type="submit" class="w-full mt-6 py-4 text-sm font-semibold tracking-wider uppercase text-white rounded-xl transition hover:shadow-lg hover:scale-[1.02]" style="background-color: var(--accent);">Place Order</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
