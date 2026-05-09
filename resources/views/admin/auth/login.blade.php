<!DOCTYPE html>
<html lang="en" x-data="{ darkMode: localStorage.getItem('darkMode') === 'true' }" x-init="$watch('darkMode', val => localStorage.setItem('darkMode', val))" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — AURA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center" style="background-color: var(--bg-primary);">
    <div class="w-full max-w-md px-6">
        <div class="text-center mb-8">
            <img src="{{ asset('logo.jpg') }}" alt="AURA" class="h-16 w-16 rounded-full mx-auto mb-4 object-cover">
            <h1 class="text-2xl font-bold tracking-widest" style="color: var(--accent);">AURA</h1>
            <p class="text-sm mt-1" style="color: var(--text-muted);">Admin Dashboard</p>
        </div>

        @if(session('error'))
        <div class="mb-4 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-500 text-sm">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="rounded-2xl border p-8 space-y-5" style="background-color: var(--card-bg); border-color: var(--card-border);">
            @csrf
            <div>
                <label class="block text-sm font-medium mb-1.5" style="color: var(--text-secondary);">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus class="w-full px-4 py-3 rounded-lg border text-sm focus:outline-none focus:ring-2" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary); --tw-ring-color: var(--accent);">
                @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1.5" style="color: var(--text-secondary);">Password</label>
                <input type="password" name="password" required class="w-full px-4 py-3 rounded-lg border text-sm focus:outline-none focus:ring-2" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary); --tw-ring-color: var(--accent);">
            </div>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="remember" class="accent-amber-600 rounded">
                <span class="text-sm" style="color: var(--text-muted);">Remember me</span>
            </label>
            <button type="submit" class="w-full py-3 text-sm font-semibold tracking-wider uppercase text-white rounded-lg transition hover:shadow-lg" style="background-color: var(--accent);">Sign In</button>
        </form>

        <div class="text-center mt-6">
            <button @click="darkMode = !darkMode" class="text-sm" style="color: var(--text-muted);">
                <span x-text="darkMode ? '☀️ Light Mode' : '🌙 Dark Mode'"></span>
            </button>
        </div>
    </div>
</body>
</html>
