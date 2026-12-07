@extends('layouts.guest')

@section('title', 'Log In')

@section('content')
<div class="flex-1 flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-surface border border-line rounded-2xl p-6 sm:p-8 sticky-note-card">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-ink">Welcome back</h1>
            <p class="mt-1 text-sm text-muted">Sign in to manage your projects and tasks.</p>
        </div>

        <x-flash />

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-ink mb-1">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-line bg-paper/50 text-ink text-sm focus:bg-surface">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-ink mb-1">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-line bg-paper/50 text-ink text-sm focus:bg-surface">
            </div>

            <div class="flex items-center gap-2">
                <input id="remember" name="remember" type="checkbox" value="1"
                       class="h-4 w-4 rounded border-line text-accent focus:ring-accent">
                <label for="remember" class="text-sm text-muted">Remember me on this device</label>
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition cursor-pointer">
                Log in
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-muted">
            Don't have an account?
            <a href="{{ route('register') }}" class="font-semibold text-accent hover:underline">Register here</a>
        </p>
    </div>
</div>
@endsection
