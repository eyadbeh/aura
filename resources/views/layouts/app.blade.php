<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" x-data="{ darkMode: localStorage.getItem('darkMode') === 'true' }" x-init="$watch('darkMode', val => localStorage.setItem('darkMode', val))" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AURA — Premium T-Shirts')</title>
    <meta name="description" content="@yield('meta_description', 'AURA — Premium quality t-shirts crafted for those who demand excellence. Shop our luxury collection.')">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800,900" rel="stylesheet" />
    @if(app()->getLocale() === 'ar')
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col" style="background-color: var(--bg-primary); color: var(--text-primary);">
    {{-- Toast Container --}}
    <div id="toast-container" class="fixed top-4 z-[100] space-y-2" style="{{ app()->getLocale() === 'ar' ? 'left: 1rem;' : 'right: 1rem;' }}"></div>

    {{-- Navigation --}}
    @include('components.navigation')

    {{-- Main Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer --}}
    @include('components.footer')

    {{-- Global Scripts --}}
    <script>
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;

        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            const bgColor = type === 'success' ? 'bg-green-600' : type === 'error' ? 'bg-red-600' : 'bg-blue-600';
            const icon = type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ';
            const iconEl = document.createElement('span');
            const messageEl = document.createElement('span');

            toast.className = `toast ${bgColor} text-white px-5 py-3 rounded-lg shadow-xl flex items-center gap-3 min-w-[300px]`;
            iconEl.className = 'text-lg font-bold';
            iconEl.textContent = icon;
            messageEl.className = 'text-sm font-medium';
            messageEl.textContent = String(message ?? '');
            toast.append(iconEl, messageEl);
            container.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('toast-exit');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Cart count update
        function updateCartBadge(count) {
            const badges = document.querySelectorAll('.cart-badge');
            badges.forEach(badge => {
                badge.textContent = count;
                badge.style.display = count > 0 ? 'flex' : 'none';
            });
        }
    </script>
    @stack('scripts')
</body>
</html>
