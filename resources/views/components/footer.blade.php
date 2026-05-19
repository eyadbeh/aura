<footer class="border-t mt-auto" style="background-color: var(--bg-secondary); border-color: var(--border-color);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            {{-- Brand --}}
            <div class="col-span-1 md:col-span-2">
                <div class="mb-4">
                    <img src="{{ asset('logo.jpg') }}" alt="AURA — High-End Apparel" class="h-14 w-auto rounded-lg object-contain">
                </div>
                <p class="text-sm leading-relaxed max-w-md" style="color: var(--text-muted);">
                    {{ __('storefront.footer_tagline') }}
                </p>
            </div>

            {{-- Quick Links --}}
            <div>
                <h4 class="text-sm font-semibold tracking-wider uppercase mb-4" style="color: var(--text-primary);">{{ __('storefront.quick_links') }}</h4>
                <ul class="space-y-2">
                    <li><a href="{{ route('home') }}" class="text-sm hover:opacity-80 transition" style="color: var(--text-muted);">{{ __('storefront.home') }}</a></li>
                    <li><a href="{{ route('products.index') }}" class="text-sm hover:opacity-80 transition" style="color: var(--text-muted);">{{ __('storefront.shop') }}</a></li>
                    <li><a href="{{ route('orders.track') }}" class="text-sm hover:opacity-80 transition" style="color: var(--text-muted);">{{ __('storefront.track_order') }}</a></li>
                </ul>
            </div>

            {{-- Contact --}}
            <div>
                <h4 class="text-sm font-semibold tracking-wider uppercase mb-4" style="color: var(--text-primary);">{{ __('storefront.contact') }}</h4>
                <ul class="space-y-2">
                    @if(\App\Models\Setting::get('contact_phone'))
                    <li class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        {{ \App\Models\Setting::get('contact_phone') }}
                    </li>
                    @endif
                    @if(\App\Models\Setting::get('contact_email'))
                    <li class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        {{ \App\Models\Setting::get('contact_email') }}
                    </li>
                    @endif
                </ul>
                <div class="flex gap-3 mt-4">
                    @if(\App\Models\Setting::get('facebook_url'))
                    <a href="{{ \App\Models\Setting::get('facebook_url') }}" class="p-2 rounded-full transition hover:opacity-80" style="background-color: var(--bg-tertiary); color: var(--text-muted);" target="_blank"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.77 7.46H14.5v-1.9c0-.9.6-1.1 1-1.1h3V.5h-4.33C10.24.5 9.5 3.44 9.5 5.32v2.15h-3v4h3v12h5v-12h3.85l.42-4z"/></svg></a>
                    @endif
                    @if(\App\Models\Setting::get('instagram_url'))
                    <a href="{{ \App\Models\Setting::get('instagram_url') }}" class="p-2 rounded-full transition hover:opacity-80" style="background-color: var(--bg-tertiary); color: var(--text-muted);" target="_blank"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg></a>
                    @endif
                    @if(\App\Models\Setting::get('tiktok_url'))
                    <a href="{{ \App\Models\Setting::get('tiktok_url') }}" class="p-2 rounded-full transition hover:opacity-80" style="background-color: var(--bg-tertiary); color: var(--text-muted);" target="_blank"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-2.88 2.5 2.89 2.89 0 01-2.89-2.89 2.89 2.89 0 012.89-2.89c.28 0 .54.04.79.1v-3.5a6.37 6.37 0 00-.79-.05A6.34 6.34 0 003.15 15.2a6.34 6.34 0 0010.86 4.46V13a8.28 8.28 0 005.58 2.17v-3.48a4.85 4.85 0 01-3.58-1.59V6.69h3.58z"/></svg></a>
                    @endif
                </div>
            </div>
        </div>

        <div class="border-t mt-8 pt-8 text-center" style="border-color: var(--border-color);">
            <p class="text-xs" style="color: var(--text-muted);">{{ __('storefront.copyright', ['year' => date('Y')]) }}</p>
        </div>
    </div>
</footer>
