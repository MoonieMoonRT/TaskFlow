@extends('layouts.app')

@section('title', 'Profile')
@section('header', 'Profile & Identity')

@section('content')
<div class="grid lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 space-y-6">
        <div class="rounded-2xl bg-note-yellow/75 border border-amber-300 p-6 sticky-note-card">
            <span class="text-xs font-semibold uppercase tracking-wider text-amber-900/80">Your Public User ID</span>
            <div class="mt-2 flex items-center justify-between gap-3">
                <span class="font-mono text-2xl font-bold text-ink tracking-wider">{{ $user->public_id }}</span>
                <button type="button" data-copy-text="{{ $user->public_id }}"
                    class="px-3 py-1.5 rounded-lg bg-surface border border-amber-300 text-xs font-semibold text-ink hover:bg-paper cursor-pointer">
                    Copy ID
                </button>
            </div>
            <p class="mt-3 text-xs text-ink/80 leading-relaxed">
                Share this ID with Project Owners so they can invite you to their projects without needing your email address.
            </p>
        </div>
    </div>

    <div class="lg:col-span-8 space-y-6">
        <section class="bg-surface border border-line rounded-2xl p-6">
            <h2 class="text-base font-semibold text-ink mb-4">Profile Information</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="profile-name" class="block text-sm font-medium text-ink mb-1">Full name</label>
                    <input id="profile-name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                           class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
                </div>

                <div>
                    <label for="profile-email" class="block text-sm font-medium text-ink mb-1">Email address</label>
                    <input id="profile-email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                           class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
                </div>

                <div class="pt-1">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition cursor-pointer">
                        Save Profile
                    </button>
                </div>
            </form>
        </section>

        <section class="bg-surface border border-line rounded-2xl p-6">
            <h2 class="text-base font-semibold text-ink mb-4">Update Password</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-ink mb-1">Current password</label>
                    <input id="current_password" name="current_password" type="password" required
                           class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
                </div>

                <div>
                    <label for="new_password" class="block text-sm font-medium text-ink mb-1">New password</label>
                    <input id="new_password" name="password" type="password" required
                           class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-sm font-medium text-ink mb-1">Confirm new password</label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" required
                           class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
                </div>

                <div class="pt-1">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ink text-white text-sm font-semibold hover:opacity-90 transition cursor-pointer">
                        Update Password
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
