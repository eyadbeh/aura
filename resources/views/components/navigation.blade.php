<nav x-data="{ open: false, searchOpen: false, searchQuery: '', suggestions: [], searchLoading: false }" class="sticky top-0 z-50 glass border-b" style="background-color: var(--bg-primary); border-color: var(--border-color);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            {{-- Logo --}}
            <a href="{{ route('home') }}" class="flex items-center flex-shrink-0">
                <img src="{{ asset('logo.jpg') }}" alt="AURA — High-End Apparel" class="h-10 sm:h-12 w-auto rounded-lg object-contain">
            </a>

            {{-- Desktop Navigation --}}
            <div class="hidden md:flex items-center gap-8">
                <a href="{{ route('home') }}" class="text-sm font-medium hover:opacity-80 transition-opacity" style="color: var(--text-secondary);">{{ __('storefront.home') }}</a>
                <a href="{{ route('products.index') }}" class="text-sm font-medium hover:opacity-80 transition-opacity" style="color: var(--text-secondary);">{{ __('storefront.shop') }}</a>
                <a href="{{ route('orders.track') }}" class="text-sm font-medium hover:opacity-80 transition-opacity" style="color: var(--text-secondary);">{{ __('storefront.track_order') }}</a>
            </div>

            {{-- Right Side --}}
            <div class="flex items-center gap-3">
                {{-- Search Toggle --}}
                <button @click="searchOpen = !searchOpen; $nextTick(() => { if(searchOpen) $refs.searchInput.focus() })" class="p-2 rounded-full hover:opacity-80 transition" style="color: var(--text-secondary);" aria-label="{{ __('storefront.search') }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </button>

                {{-- Locale Switcher --}}
                @if(app()->getLocale() === 'ar')
                    <a href="{{ route('locale.switch', 'en') }}" class="text-xs font-semibold px-2 py-1 rounded-md hover:opacity-80 transition" style="color: var(--text-secondary); background-color: var(--bg-tertiary);">EN</a>
                @else
                    <a href="{{ route('locale.switch', 'ar') }}" class="text-xs font-semibold px-2 py-1 rounded-md hover:opacity-80 transition" style="color: var(--text-secondary); background-color: var(--bg-tertiary);">عربي</a>
                @endif

                {{-- Dark/Light Mode Toggle --}}
                <button @click="darkMode = !darkMode" class="p-2 rounded-full hover:opacity-80 transition" style="color: var(--text-secondary);" aria-label="Toggle theme">
                    <svg x-show="!darkMode" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    <svg x-show="darkMode" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </button>

                {{-- Cart --}}
                <a href="{{ route('cart.index') }}" class="relative p-2 rounded-full hover:opacity-80 transition" style="color: var(--text-secondary);">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    <span class="cart-badge absolute -top-1 -right-1 w-5 h-5 rounded-full text-xs font-bold flex items-center justify-center text-white" style="background-color: var(--accent); {{ app(\App\Services\CartService::class)->getItemCount() > 0 ? '' : 'display: none;' }}">
                        {{ app(\App\Services\CartService::class)->getItemCount() }}
                    </span>
                </a>

                {{-- Mobile Menu Toggle --}}
                <button @click="open = !open" class="md:hidden p-2 rounded-lg" style="color: var(--text-secondary);">
                    <svg x-show="!open" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="open" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Search Overlay --}}
    <div x-show="searchOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2" class="border-t" style="background-color: var(--bg-secondary); border-color: var(--border-color);" @click.outside="searchOpen = false" @keydown.escape.window="searchOpen = false">
        <div class="max-w-3xl mx-auto px-4 py-4 relative">
            <form action="{{ route('search') }}" method="GET" class="relative">
                <input x-ref="searchInput" type="text" name="q" x-model="searchQuery" @input.debounce.300ms="
                    if(searchQuery.length >= 2) {
                        searchLoading = true;
                        fetch('{{ route('search.suggestions') }}?q=' + encodeURIComponent(searchQuery))
                            .then(r => r.json())
                            .then(d => { suggestions = d.results; searchLoading = false; })
                            .catch(() => { searchLoading = false; });
                    } else { suggestions = []; }
                " placeholder="{{ __('storefront.search_placeholder') }}" class="w-full px-5 py-3 ps-12 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-[var(--accent)]" style="background-color: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);" autocomplete="off">
                <svg class="w-5 h-5 absolute start-4 top-1/2 -translate-y-1/2" style="color: var(--text-muted);" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </form>

            {{-- Suggestions Dropdown --}}
            <div x-show="suggestions.length > 0 && searchQuery.length >= 2" x-transition class="absolute start-4 end-4 top-full mt-1 rounded-xl border shadow-xl overflow-hidden z-50" style="background-color: var(--card-bg); border-color: var(--card-border);">
                <template x-for="item in suggestions" :key="item.id">
                    <a :href="item.url" class="flex items-center gap-3 px-4 py-3 hover:opacity-80 transition border-b last:border-0" style="border-color: var(--border-color);">
                        <img :src="item.image" :alt="item.name" class="w-10 h-10 rounded-lg object-cover flex-shrink-0" style="background-color: var(--bg-tertiary);">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium truncate" style="color: var(--text-primary);" x-text="item.name"></p>
                            <p class="text-xs" style="color: var(--accent);" x-text="item.price + ' EGP'"></p>
                        </div>
                    </a>
                </template>
            </div>
        </div>
    </div>

    {{-- Mobile Menu --}}
    <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2" class="md:hidden border-t" style="background-color: var(--bg-secondary); border-color: var(--border-color);">
        <div class="px-4 py-4 space-y-3">
            <a href="{{ route('home') }}" class="block py-2 text-sm font-medium" style="color: var(--text-secondary);">{{ __('storefront.home') }}</a>
            <a href="{{ route('products.index') }}" class="block py-2 text-sm font-medium" style="color: var(--text-secondary);">{{ __('storefront.shop') }}</a>
            <a href="{{ route('orders.track') }}" class="block py-2 text-sm font-medium" style="color: var(--text-secondary);">{{ __('storefront.track_order') }}</a>
        </div>
    </div>
</nav>
