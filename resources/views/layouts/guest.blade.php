<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'TaskFlow') — TaskFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper text-ink antialiased flex flex-col">
    <header class="border-b border-line bg-surface/90 backdrop-blur-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-semibold text-lg tracking-tight text-ink">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-note-yellow border border-amber-300 shadow-xs text-ink font-bold text-sm">TF</span>
                <span>TaskFlow</span>
            </a>
            <nav class="flex items-center gap-3">
                <a href="{{ route('login') }}" class="px-3.5 py-2 text-sm font-medium text-ink hover:text-accent transition">Log in</a>
                <a href="{{ route('register') }}" class="px-4 py-2 text-sm font-medium rounded-lg bg-accent text-white hover:bg-accent-hover transition shadow-xs">Get Started</a>
            </nav>
        </div>
    </header>

    <main class="flex-1 flex flex-col">
        @yield('content')
    </main>
</body>
</html>
