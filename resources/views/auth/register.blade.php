@extends('layouts.guest')

@section('title', 'Register')

@section('content')
<div class="flex-1 flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-surface border border-line rounded-2xl p-6 sm:p-8 sticky-note-card">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-ink">Create your account</h1>
            <p class="mt-1 text-sm text-muted">You will receive a unique Public User ID for project invitations.</p>
        </div>

        <x-flash />

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium text-ink mb-1">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-line bg-paper/50 text-ink text-sm focus:bg-surface">
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-ink mb-1">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-line bg-paper/50 text-ink text-sm focus:bg-surface">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-ink mb-1">Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-line bg-paper/50 text-ink text-sm focus:bg-surface">
                <p class="mt-1 text-xs text-muted">Minimum 8 characters.</p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-ink mb-1">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-line bg-paper/50 text-ink text-sm focus:bg-surface">
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition cursor-pointer">
                Create Account
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-muted">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-accent hover:underline">Log in</a>
        </p>
    </div>
</div>
@endsection
