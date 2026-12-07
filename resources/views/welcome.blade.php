@extends('layouts.guest')

@section('title', 'Collaborative Project & Task Review')

@section('content')
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-20 grid lg:grid-cols-12 gap-10 items-center">
    <div class="lg:col-span-6 space-y-6">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-note-yellow border border-amber-300 text-xs font-semibold text-ink">
            Digital Sticky Notes + Clear Review Workflow
        </span>
        <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-ink leading-tight">
            Organize projects, assign sections, and verify every deliverable.
        </h1>
        <p class="text-base sm:text-lg text-muted leading-relaxed">
            TaskFlow keeps project ownership clear, teams aligned across Work Sections, and task completion backed by verified PNG evidence before anything is marked Done.
        </p>
        <div class="flex flex-wrap gap-3 pt-2">
            <a href="{{ route('register') }}" class="px-5 py-3 rounded-xl bg-accent text-white font-semibold text-sm hover:bg-accent-hover transition shadow-xs">
                Create Free Account
            </a>
            <a href="{{ route('login') }}" class="px-5 py-3 rounded-xl bg-surface border border-line text-ink font-semibold text-sm hover:bg-paper transition">
                Sign In to Workspace
            </a>
        </div>
    </div>

    <div class="lg:col-span-6 grid grid-cols-2 gap-4">
        <div class="rounded-2xl bg-note-yellow/80 border border-amber-300 p-5 sticky-note-card space-y-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-amber-900/75">To Do</span>
            <h2 class="font-bold text-ink">Design System & Wireframes</h2>
            <p class="text-xs text-ink/80">Assign members via Public User ID and organize work into focused sections.</p>
        </div>
        <div class="rounded-2xl bg-note-lavender/80 border border-violet-300 p-5 sticky-note-card space-y-2 mt-4">
            <span class="text-xs font-semibold uppercase tracking-wider text-violet-900/75">In Progress</span>
            <h2 class="font-bold text-ink">Section Ownership</h2>
            <p class="text-xs text-ink/80">Section members create tasks, track checklists, and update progress transparently.</p>
        </div>
        <div class="rounded-2xl bg-note-pink/80 border border-rose-300 p-5 sticky-note-card space-y-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-rose-900/75">In Review</span>
            <h2 class="font-bold text-ink">PNG Evidence Gate</h2>
            <p class="text-xs text-ink/80">Assignees attach private PNG proof; Owners approve or request revision.</p>
        </div>
        <div class="rounded-2xl bg-note-sage/80 border border-emerald-300 p-5 sticky-note-card space-y-2 mt-4">
            <span class="text-xs font-semibold uppercase tracking-wider text-emerald-900/75">Done</span>
            <h2 class="font-bold text-ink">Clean Storage Lifecycle</h2>
            <p class="text-xs text-ink/80">Download or delete approved evidence while keeping complete audit history.</p>
        </div>
    </div>
</section>
@endsection
