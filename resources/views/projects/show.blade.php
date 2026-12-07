@extends('layouts.app')

@section('title', $project->name)
@section('header', 'Project Overview')

@section('content')
<x-project-nav :project="$project" :is-owner="$isOwner" :pending-reviews-count="$pendingReviewsCount" />

<div class="space-y-6">
    {{-- Project Progress & Key Metrics --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="sm:col-span-2 bg-surface border border-line rounded-2xl p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-muted">Overall Progress</span>
                <span class="text-2xl font-bold text-ink">{{ $projectProgress }}%</span>
            </div>
            <div class="my-3 h-3 rounded-full bg-paper border border-line overflow-hidden" role="progressbar" aria-valuenow="{{ $projectProgress }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full bg-accent rounded-full transition-all" style="width: {{ $projectProgress }}%"></div>
            </div>
            <p class="text-xs text-muted">Calculated as the average progress of Work Sections with active tasks.</p>
        </div>

        <div class="bg-surface border border-line rounded-2xl p-5">
            <p class="text-xs font-medium text-muted">Total Tasks</p>
            <p class="mt-2 text-2xl font-bold text-ink">{{ $totalTasks }}</p>
            <p class="mt-1 text-xs text-muted">{{ $doneTasks }} Done</p>
        </div>

        <div class="bg-note-pink/65 border border-rose-300 rounded-2xl p-5 sticky-note-card">
            <p class="text-xs font-medium text-rose-950/80">In Review</p>
            <p class="mt-2 text-2xl font-bold text-ink">{{ $inReviewTasks }}</p>
            <p class="mt-1 text-xs text-rose-950/75">Not counted as Done yet</p>
        </div>

        <div class="bg-surface border border-line rounded-2xl p-5">
            <p class="text-xs font-medium text-muted">Overdue Tasks</p>
            <p class="mt-2 text-2xl font-bold {{ $overdueTasks > 0 ? 'text-rose-700' : 'text-ink' }}">{{ $overdueTasks }}</p>
            <p class="mt-1 text-xs text-muted">{{ $project->members->count() }} project members</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 space-y-6">
            @if($project->description)
                <section class="bg-surface border border-line rounded-2xl p-5">
                    <h3 class="text-sm font-semibold text-ink mb-2">About This Project</h3>
                    <p class="text-sm text-muted whitespace-pre-line leading-relaxed">{{ $project->description }}</p>
                </section>
            @endif

            {{-- Work Sections Summary --}}
            <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-ink">Work Sections</h3>
                        <p class="text-xs text-muted">Breakdown of deliverables and section ownership.</p>
                    </div>
                    <a href="{{ route('projects.sections.index', $project) }}" class="text-xs font-semibold text-accent hover:underline">Manage Sections →</a>
                </div>

                @if($sectionSummaries->isEmpty())
                    <div class="p-6 rounded-xl bg-paper/60 border border-dashed border-line text-center">
                        <p class="text-sm font-medium text-ink">No work sections yet</p>
                        <p class="text-xs text-muted mt-1">
                            {{ $isOwner ? 'Create your first Work Section to start organizing tasks and assigning members.' : 'The Project Owner has not created any Work Sections yet.' }}
                        </p>
                    </div>
                @else
                    <div class="grid sm:grid-cols-2 gap-4">
                        @foreach($sectionSummaries as $item)
                            @php
                                $sec = $item['section'];
                                $m = $item['metrics'];
                            @endphp
                            <a href="{{ route('projects.sections.show', [$project, $sec]) }}"
                               class="block p-4 rounded-xl border border-line bg-paper/40 hover:border-accent/60 transition space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <h4 class="font-semibold text-ink">{{ $sec->name }}</h4>
                                    <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-note-yellow border border-amber-300 text-ink">
                                        {{ $m['percentage'] !== null ? $m['percentage'].'%' : '—' }}
                                    </span>
                                </div>
                                <div class="h-1.5 rounded-full bg-line overflow-hidden">
                                    <div class="h-full bg-accent rounded-full" style="width: {{ $m['percentage'] ?? 0 }}%"></div>
                                </div>
                                <div class="flex items-center justify-between text-xs text-muted">
                                    <span>{{ $m['done'] }}/{{ $m['total'] }} done</span>
                                    <span>{{ $sec->members->count() }} members</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="lg:col-span-4 space-y-6">
            {{-- Team Members --}}
            <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-ink">Team ({{ $project->members->count() }})</h3>
                    <a href="{{ route('projects.members.index', $project) }}" class="text-xs font-semibold text-accent hover:underline">View all</a>
                </div>
                <ul class="space-y-2.5">
                    @foreach($project->members->take(6) as $member)
                        <li class="flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="h-7 w-7 rounded-full bg-note-lavender border border-violet-300 flex items-center justify-center font-semibold text-ink shrink-0">
                                    {{ strtoupper(substr($member->name, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="font-medium text-ink truncate">{{ $member->name }}</p>
                                    <p class="font-mono text-[11px] text-muted">{{ $member->public_id }}</p>
                                </div>
                            </div>
                            @if($project->isOwner($member))
                                <span class="px-2 py-0.5 rounded-full bg-note-yellow border border-amber-300 text-[11px] font-semibold">Owner</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Recent Activity --}}
            <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-ink">Recent Activity</h3>
                    <a href="{{ route('projects.activity', $project) }}" class="text-xs font-semibold text-accent hover:underline">Full log</a>
                </div>
                <div class="space-y-3">
                    @forelse($recentActivities as $act)
                        <div class="text-xs border-l-2 border-amber-300 pl-3 space-y-0.5">
                            <p class="text-ink">{{ $act->description }}</p>
                            <p class="text-muted">{{ $act->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-muted">No activity recorded yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
