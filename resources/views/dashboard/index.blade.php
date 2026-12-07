@extends('layouts.app')

@section('title', 'Overview')
@section('header', 'Personal Dashboard')

@section('content')
<div class="space-y-6">
    {{-- Greeting & Quick Actions --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-surface border border-line rounded-2xl p-5">
        <div>
            <p class="text-xs font-medium uppercase tracking-wider text-muted">{{ now()->format('l, d F Y') }}</p>
            <h2 class="text-xl sm:text-2xl font-bold text-ink mt-0.5">Hello, {{ $user->name }}</h2>
            <p class="text-sm text-muted mt-0.5">Here is what needs your attention across your projects today.</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('projects.create') }}" class="px-4 py-2 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition shadow-xs">
                + Create Project
            </a>
            <a href="{{ route('invitations.index') }}" class="px-4 py-2 rounded-xl bg-note-yellow/75 border border-amber-300 text-ink text-sm font-semibold hover:bg-note-yellow transition">
                Invitations @if(($pendingInvitationsCount ?? 0) > 0) ({{ $pendingInvitationsCount }}) @endif
            </a>
        </div>
    </div>

    {{-- 5 Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="rounded-2xl bg-surface border border-line p-4">
            <p class="text-xs font-medium text-muted">Assigned to Me</p>
            <p class="mt-2 text-2xl font-bold text-ink">{{ $summary['assigned'] }}</p>
            <p class="mt-1 text-xs text-muted">Active & completed tasks</p>
        </div>
        <div class="rounded-2xl bg-note-lavender/65 border border-violet-300 p-4 sticky-note-card">
            <p class="text-xs font-medium text-violet-950/75">In Progress</p>
            <p class="mt-2 text-2xl font-bold text-ink">{{ $summary['in_progress'] }}</p>
            <p class="mt-1 text-xs text-violet-950/75">Currently being worked</p>
        </div>
        <div class="rounded-2xl bg-note-pink/65 border border-rose-300 p-4 sticky-note-card">
            <p class="text-xs font-medium text-rose-950/75">In Review</p>
            <p class="mt-2 text-2xl font-bold text-ink">{{ $summary['in_review'] }}</p>
            <p class="mt-1 text-xs text-rose-950/75">Waiting for Owner review</p>
        </div>
        <div class="rounded-2xl bg-rose-50 border border-rose-300 p-4">
            <p class="text-xs font-medium text-rose-800">Overdue</p>
            <p class="mt-2 text-2xl font-bold text-rose-900">{{ $summary['overdue'] }}</p>
            <p class="mt-1 text-xs text-rose-700">Past deadline & not done</p>
        </div>
        <div class="rounded-2xl bg-note-sage/65 border border-emerald-300 p-4 sticky-note-card">
            <p class="text-xs font-medium text-emerald-950/75">Completed</p>
            <p class="mt-2 text-2xl font-bold text-ink">{{ $summary['completed'] }}</p>
            <p class="mt-1 text-xs text-emerald-950/75">Approved by Owner</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        {{-- Left Column: My Tasks Table + Progress per Project --}}
        <div class="lg:col-span-8 space-y-6">
            <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-ink">My Tasks</h3>
                        <p class="text-xs text-muted">Filter tasks assigned to you across all projects.</p>
                    </div>
                    <a href="{{ route('tasks.my') }}" class="text-xs font-semibold text-accent hover:underline">Open full My Tasks →</a>
                </div>

                <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                    <div>
                        <label for="dash-project" class="sr-only">Project</label>
                        <select id="dash-project" name="project_id" class="w-full px-3 py-1.5 rounded-lg border border-line bg-paper/50 text-xs text-ink">
                            <option value="">All Projects</option>
                            @foreach($projectProgress as $item)
                                <option value="{{ $item['project']->id }}" @selected(request('project_id') == $item['project']->id)>
                                    {{ $item['project']->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="dash-status" class="sr-only">Status</label>
                        <select id="dash-status" name="status" class="w-full px-3 py-1.5 rounded-lg border border-line bg-paper/50 text-xs text-ink">
                            <option value="">All Statuses</option>
                            @foreach($statuses as $st)
                                <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="dash-priority" class="sr-only">Priority</label>
                        <select id="dash-priority" name="priority" class="w-full px-3 py-1.5 rounded-lg border border-line bg-paper/50 text-xs text-ink">
                            <option value="">All Priorities</option>
                            @foreach($priorities as $pr)
                                <option value="{{ $pr->value }}" @selected(request('priority') === $pr->value)>{{ $pr->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 px-3 py-1.5 rounded-lg bg-ink text-white text-xs font-semibold hover:opacity-90 cursor-pointer">Filter</button>
                        @if(request()->hasAny(['project_id', 'status', 'priority']))
                            <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-lg border border-line text-xs text-muted hover:text-ink">Reset</a>
                        @endif
                    </div>
                </form>

                <div class="overflow-x-auto border border-line rounded-xl">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-paper/70 border-b border-line text-xs uppercase tracking-wider text-muted">
                            <tr>
                                <th class="px-4 py-2.5 font-semibold">Task</th>
                                <th class="px-4 py-2.5 font-semibold">Project / Section</th>
                                <th class="px-4 py-2.5 font-semibold">Priority</th>
                                <th class="px-4 py-2.5 font-semibold">Status</th>
                                <th class="px-4 py-2.5 font-semibold">Deadline</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse($tasks->take(10) as $task)
                                <tr class="hover:bg-paper/40 transition">
                                    <td class="px-4 py-3 font-medium text-ink">
                                        <a href="{{ route('tasks.show', $task) }}" class="hover:text-accent hover:underline">{{ $task->title }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-muted">
                                        <div class="font-medium text-ink">{{ $task->workSection->project->name }}</div>
                                        <div>{{ $task->workSection->name }}</div>
                                    </td>
                                    <td class="px-4 py-3"><x-priority-badge :priority="$task->priority" /></td>
                                    <td class="px-4 py-3"><x-status-badge :status="$task->status" /></td>
                                    <td class="px-4 py-3 text-xs">
                                        @if($task->deadline)
                                            <span class="{{ $task->isOverdue() ? 'text-rose-700 font-semibold' : 'text-muted' }}">
                                                {{ $task->deadline->format('d M Y') }}
                                                @if($task->isOverdue()) (Overdue) @endif
                                            </span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-xs text-muted">
                                        No assigned tasks match your current filters.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Progress per Project --}}
            <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold text-ink">Progress per Project</h3>
                    <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-accent hover:underline">All Projects →</a>
                </div>

                @if($projectProgress->isEmpty())
                    <div class="p-6 rounded-xl bg-paper/60 border border-dashed border-line text-center">
                        <p class="text-sm font-medium text-ink">You are not part of any project yet.</p>
                        <p class="text-xs text-muted mt-1">Create a new project or accept an invitation to begin.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($projectProgress as $item)
                            <div class="p-3.5 rounded-xl border border-line bg-paper/35 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('projects.show', $item['project']) }}" class="text-sm font-semibold text-ink hover:text-accent">
                                            {{ $item['project']->name }}
                                        </a>
                                        <span class="text-[11px] px-2 py-0.5 rounded-full border {{ $item['is_owner'] ? 'bg-note-yellow border-amber-300 text-ink font-semibold' : 'bg-surface border-line text-muted' }}">
                                            {{ $item['is_owner'] ? 'Owner' : 'Member' }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-3 text-xs">
                                        @if($item['in_review_count'] > 0)
                                            <span class="px-2 py-0.5 rounded-full bg-note-pink border border-rose-300 text-ink font-medium">
                                                {{ $item['in_review_count'] }} in review
                                            </span>
                                        @endif
                                        <span class="font-bold text-ink">{{ $item['progress'] }}%</span>
                                    </div>
                                </div>
                                <div class="h-2 rounded-full bg-line overflow-hidden" role="progressbar" aria-valuenow="{{ $item['progress'] }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="h-full rounded-full bg-accent transition-all" style="width: {{ $item['progress'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- Right Column: Donut Chart, Upcoming Deadlines, Recent Activity --}}
        <div class="lg:col-span-4 space-y-6">
            <x-donut-chart :segments="$statusDistribution" title="Personal Task Status" center-label="My Tasks" />

            <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
                <h3 class="text-sm font-semibold text-ink">Upcoming Deadlines</h3>
                @forelse($upcomingDeadlines as $task)
                    <a href="{{ route('tasks.show', $task) }}" class="block p-3 rounded-xl border border-line hover:border-accent/50 bg-paper/40 transition">
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-sm font-medium text-ink line-clamp-1">{{ $task->title }}</span>
                            <span class="text-xs shrink-0 {{ $task->isOverdue() ? 'text-rose-700 font-semibold' : 'text-muted' }}">
                                {{ $task->deadline->format('d M') }}
                            </span>
                        </div>
                        <div class="mt-1 flex items-center justify-between text-xs text-muted">
                            <span>{{ $task->workSection->project->name }}</span>
                            <span>{{ $task->status->label() }}</span>
                        </div>
                    </a>
                @empty
                    <p class="text-xs text-muted py-3">No upcoming task deadlines.</p>
                @endforelse
            </section>

            <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
                <h3 class="text-sm font-semibold text-ink">Recent Activity</h3>
                <div class="space-y-3">
                    @forelse($recentActivities as $activity)
                        <div class="text-xs border-l-2 border-amber-300 pl-3 space-y-0.5">
                            <p class="text-ink">{{ $activity->description }}</p>
                            <p class="text-muted">{{ $activity->project->name }} • {{ $activity->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-muted">No recent project activity yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
