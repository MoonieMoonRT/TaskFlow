@props(['project', 'isOwner' => false, 'pendingReviewsCount' => 0])

<div class="mb-6 bg-surface border border-line rounded-2xl p-4 sm:p-5">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-xl font-bold text-ink">{{ $project->name }}</h2>
                <x-status-badge :status="$project->status" />
                @if($isOwner)
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-900 border border-amber-300">Owner</span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-paper text-muted border border-line">Member</span>
                @endif
            </div>
            @if($project->deadline)
                <p class="mt-1 text-xs text-muted">
                    Project Deadline: <span class="font-medium text-ink">{{ $project->deadline->format('d M Y') }}</span>
                </p>
            @endif
        </div>
    </div>

    <nav aria-label="Project navigation" class="mt-4 pt-3 border-t border-line flex flex-wrap gap-1.5">
        <a href="{{ route('projects.show', $project) }}"
           class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('projects.show') ? 'bg-note-yellow text-ink border border-amber-300 font-semibold' : 'text-muted hover:text-ink hover:bg-paper' }}">
            Overview
        </a>
        <a href="{{ route('projects.board', $project) }}"
           class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('projects.board') ? 'bg-note-lavender text-ink border border-violet-300 font-semibold' : 'text-muted hover:text-ink hover:bg-paper' }}">
            Board
        </a>
        <a href="{{ route('projects.sections.index', $project) }}"
           class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('projects.sections.*') ? 'bg-note-yellow text-ink border border-amber-300 font-semibold' : 'text-muted hover:text-ink hover:bg-paper' }}">
            Work Sections
        </a>
        <a href="{{ route('projects.members.index', $project) }}"
           class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('projects.members.*') ? 'bg-note-yellow text-ink border border-amber-300 font-semibold' : 'text-muted hover:text-ink hover:bg-paper' }}">
            Members
        </a>
        @if($isOwner)
            <a href="{{ route('projects.reviews.index', $project) }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('projects.reviews.*', 'submissions.*') ? 'bg-note-pink text-ink border border-rose-300 font-semibold' : 'text-muted hover:text-ink hover:bg-paper' }}">
                <span>Review Queue</span>
                @if($pendingReviewsCount > 0)
                    <span class="px-1.5 py-0.2 rounded-full text-xs font-bold bg-accent text-white">{{ $pendingReviewsCount }}</span>
                @endif
            </a>
            <a href="{{ route('projects.team-dashboard', $project) }}"
               class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('projects.team-dashboard') ? 'bg-note-sage text-ink border border-emerald-300 font-semibold' : 'text-muted hover:text-ink hover:bg-paper' }}">
                Team Dashboard
            </a>
        @endif
        <a href="{{ route('projects.activity', $project) }}"
           class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('projects.activity') ? 'bg-note-yellow text-ink border border-amber-300 font-semibold' : 'text-muted hover:text-ink hover:bg-paper' }}">
            Activity
        </a>
        @if($isOwner)
            <a href="{{ route('projects.edit', $project) }}"
               class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('projects.edit') ? 'bg-note-yellow text-ink border border-amber-300 font-semibold' : 'text-muted hover:text-ink hover:bg-paper' }}">
                Settings
            </a>
        @endif
    </nav>
</div>
