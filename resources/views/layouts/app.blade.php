<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Overview') — TaskFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper text-ink antialiased">
    @php
        $user = auth()->user();
        $navItems = [
            ['label' => 'Overview', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard'), 'badge' => 0],
            ['label' => 'My Tasks', 'route' => 'tasks.my', 'active' => request()->routeIs('tasks.my'), 'badge' => 0],
            ['label' => 'My Projects', 'route' => 'projects.index', 'active' => request()->routeIs('projects.*', 'sections.*', 'tasks.show', 'submissions.*'), 'badge' => 0],
            ['label' => 'Invitations', 'route' => 'invitations.index', 'active' => request()->routeIs('invitations.*'), 'badge' => $pendingInvitationsCount ?? 0],
            ['label' => 'Notifications', 'route' => 'notifications.index', 'active' => request()->routeIs('notifications.*'), 'badge' => $unreadNotificationsCount ?? 0],
            ['label' => 'Profile', 'route' => 'profile.edit', 'active' => request()->routeIs('profile.*'), 'badge' => 0],
        ];
    @endphp

    <div class="min-h-screen flex">
        {{-- Mobile Sidebar Backdrop --}}
        <div id="mobile-sidebar-backdrop" class="fixed inset-0 z-30 bg-ink/30 hidden lg:hidden" aria-hidden="true"></div>

        {{-- Sidebar --}}
        <aside id="mobile-sidebar" aria-label="Primary navigation"
            class="fixed inset-y-0 left-0 z-40 w-64 bg-surface border-r border-line flex flex-col transform -translate-x-full transition-transform duration-200 lg:translate-x-0 lg:static lg:inset-auto lg:shrink-0">
            <div class="h-16 px-5 border-b border-line flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-semibold text-lg tracking-tight text-ink">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-note-yellow border border-amber-300 shadow-xs text-ink font-bold text-sm">TF</span>
                    <span>TaskFlow</span>
                </a>
                <button id="close-sidebar-btn" type="button" class="lg:hidden p-1.5 rounded-lg text-muted hover:text-ink hover:bg-paper" aria-label="Close navigation">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-4 flex-1 overflow-y-auto space-y-6">
                {{-- User Public ID Sticky Card --}}
                <div class="rounded-xl bg-note-yellow/55 border border-amber-300/80 p-3.5 sticky-note-card">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-900/75">Public User ID</span>
                        <button type="button" data-copy-text="{{ $user->public_id }}"
                            class="text-[11px] font-medium px-2 py-0.5 rounded bg-surface/80 border border-amber-300 hover:bg-surface text-ink transition cursor-pointer">
                            Copy
                        </button>
                    </div>
                    <div class="mt-1 font-mono text-sm font-semibold text-ink tracking-wide">{{ $user->public_id }}</div>
                    <div class="mt-0.5 text-xs text-muted truncate">{{ $user->name }}</div>
                </div>

                <nav class="space-y-1">
                    @foreach($navItems as $item)
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition {{ $item['active'] ? 'bg-paper text-ink border border-line shadow-2xs font-semibold' : 'text-muted hover:text-ink hover:bg-paper/60' }}">
                            <span>{{ $item['label'] }}</span>
                            @if($item['badge'] > 0)
                                <span class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 text-xs font-semibold rounded-full bg-accent text-white">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                <div class="pt-4 border-t border-line">
                    <a href="{{ route('projects.create') }}"
                       class="flex items-center justify-center gap-2 w-full px-3.5 py-2.5 rounded-xl bg-accent text-white text-sm font-medium hover:bg-accent-hover transition shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>New Project</span>
                    </a>
                </div>
            </div>

            <div class="p-4 border-t border-line">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium text-muted hover:text-rose-700 hover:bg-rose-50 transition cursor-pointer">
                        <span>Log out</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div class="flex-1 min-w-0 flex flex-col">
            <header class="sticky top-0 z-20 h-16 bg-surface/95 backdrop-blur-sm border-b border-line px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button id="open-sidebar-btn" type="button" class="lg:hidden p-2 rounded-lg border border-line text-ink hover:bg-paper" aria-label="Open navigation" aria-expanded="false">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-semibold text-ink truncate">@yield('header', 'Overview')</h1>
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <form method="GET" action="{{ route('tasks.my') }}" class="hidden sm:block">
                        <label for="topbar-task-search" class="sr-only">Search my tasks</label>
                        <input id="topbar-task-search" name="q" type="search" value="{{ request('q') }}" placeholder="Search tasks..."
                               class="w-48 md:w-64 px-3 py-1.5 text-sm rounded-lg bg-paper border border-line text-ink placeholder:text-muted focus:bg-surface">
                    </form>

                    <a href="{{ route('notifications.index') }}" class="relative p-2 rounded-lg border border-line bg-paper/60 hover:bg-paper text-ink transition" aria-label="Notifications">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        @if(($unreadNotificationsCount ?? 0) > 0)
                            <span class="absolute -top-1 -right-1 inline-flex items-center justify-center min-w-4 h-4 px-1 text-[10px] font-bold rounded-full bg-accent text-white">
                                {{ $unreadNotificationsCount }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg border border-line bg-paper/60 hover:bg-paper transition">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-note-lavender border border-violet-300 text-xs font-semibold text-ink">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </span>
                        <span class="hidden md:inline text-sm font-medium text-ink max-w-28 truncate">{{ $user->name }}</span>
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                <x-flash />
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
