@extends('layouts.app')

@section('title', 'Team Dashboard — '.$project->name)
@section('header', 'Team Dashboard (Owner)')

@section('content')
<x-project-nav :project="$project" :is-owner="true" :pending-reviews-count="$analytics['in_review_count']" />

<div class="space-y-6">
    {{-- Project Progress & KPI Summary --}}
    <div class="bg-surface border border-line rounded-2xl p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-semibold text-ink">Project Completion Progress</h3>
                <p class="text-xs text-muted">Average of Work Section progress (excluding empty sections). Tasks In Review are not counted as Done.</p>
            </div>
            <span class="text-3xl font-bold text-ink">{{ $analytics['project_progress'] }}%</span>
        </div>
        <div class="h-3.5 rounded-full bg-paper border border-line overflow-hidden" role="progressbar" aria-valuenow="{{ $analytics['project_progress'] }}" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full bg-accent rounded-full transition-all" style="width: {{ $analytics['project_progress'] }}%"></div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 pt-2">
            <div class="p-3 rounded-xl bg-paper/70 border border-line">
                <p class="text-xs text-muted">Total Tasks</p>
                <p class="text-xl font-bold text-ink mt-1">{{ $analytics['total_tasks'] }}</p>
            </div>
            <div class="p-3 rounded-xl bg-note-yellow/65 border border-amber-300">
                <p class="text-xs text-amber-950/80">To Do</p>
                <p class="text-xl font-bold text-ink mt-1">{{ $analytics['to_do_count'] }}</p>
            </div>
            <div class="p-3 rounded-xl bg-note-lavender/65 border border-violet-300">
                <p class="text-xs text-violet-950/80">In Progress</p>
                <p class="text-xl font-bold text-ink mt-1">{{ $analytics['in_progress_count'] }}</p>
            </div>
            <div class="p-3 rounded-xl bg-note-pink/65 border border-rose-300">
                <p class="text-xs text-rose-950/80">In Review</p>
                <p class="text-xl font-bold text-ink mt-1">{{ $analytics['in_review_count'] }}</p>
            </div>
            <div class="p-3 rounded-xl bg-note-sage/65 border border-emerald-300">
                <p class="text-xs text-emerald-950/80">Done</p>
                <p class="text-xl font-bold text-ink mt-1">{{ $analytics['done_count'] }}</p>
            </div>
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-300">
                <p class="text-xs text-rose-800">Overdue</p>
                <p class="text-xl font-bold text-rose-900 mt-1">{{ $analytics['overdue_count'] }}</p>
            </div>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="grid lg:grid-cols-3 gap-6">
        <x-donut-chart :segments="$analytics['status_distribution']" title="Task Status Distribution" center-label="Tasks" />

        {{-- Section Progress Horizontal Bar Chart --}}
        <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-ink">Section Progress</h3>
                <span class="text-xs text-muted">{{ $analytics['section_rows']->count() }} sections</span>
            </div>
            @if($analytics['section_rows']->isEmpty())
                <p class="text-xs text-muted py-8 text-center">No work sections created yet.</p>
            @else
                <div class="space-y-3">
                    @foreach($analytics['section_rows'] as $row)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-ink truncate">{{ $row['section']->name }}</span>
                                <span class="font-semibold text-ink">
                                    {{ $row['percentage'] !== null ? $row['percentage'].'%' : '—' }}
                                </span>
                            </div>
                            <div class="h-2.5 rounded-full bg-paper border border-line overflow-hidden">
                                <div class="h-full bg-emerald-600/80 rounded-full" style="width: {{ $row['percentage'] ?? 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Weekly Completion Trend SVG Line Chart --}}
        @php
            $weeks = $analytics['weekly_completed'];
            $maxCompleted = max(1, (int) $weeks->max('completed'));
            $points = $weeks->values()->map(function ($w, $idx) use ($maxCompleted) {
                $x = 20 + ($idx * 80);
                $y = 90 - (($w['completed'] / $maxCompleted) * 65);
                return ['x' => $x, 'y' => round($y, 1), 'label' => $w['label'], 'completed' => $w['completed']];
            });
            $polyline = $points->map(fn ($p) => "{$p['x']},{$p['y']}")->implode(' ');
        @endphp
        <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-ink">Task Completion Trend</h3>
                <span class="text-xs text-muted">Last 4 weeks</span>
            </div>
            <svg viewBox="0 0 280 120" class="w-full h-36" role="img" aria-label="Weekly task completion trend">
                <line x1="20" y1="90" x2="260" y2="90" stroke="#E8E3D8" stroke-width="1" />
                <line x1="20" y1="25" x2="260" y2="25" stroke="#F0ECE1" stroke-dasharray="3 3" stroke-width="1" />
                <polyline fill="none" stroke="#D97745" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" points="{{ $polyline }}" />
                @foreach($points as $p)
                    <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4.5" fill="#D97745" stroke="#FFFFFF" stroke-width="1.5" />
                    <text x="{{ $p['x'] }}" y="{{ $p['y'] - 9 }}" text-anchor="middle" font-size="10" font-weight="600" fill="#252525">{{ $p['completed'] }}</text>
                    <text x="{{ $p['x'] }}" y="108" text-anchor="middle" font-size="9" fill="#77736B">{{ $p['label'] }}</text>
                @endforeach
            </svg>
        </section>
    </div>

    {{-- Section Progress Table & Member Workload --}}
    <div class="grid lg:grid-cols-12 gap-6">
        <section class="lg:col-span-7 bg-surface border border-line rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-line flex items-center justify-between">
                <h3 class="text-base font-semibold text-ink">Progress per Work Section</h3>
                <a href="{{ route('projects.sections.index', $project) }}" class="text-xs font-semibold text-accent hover:underline">Manage →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-paper/70 border-b border-line text-xs uppercase tracking-wider text-muted">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Work Section</th>
                            <th class="px-4 py-3 font-semibold">Members</th>
                            <th class="px-4 py-3 font-semibold">Total</th>
                            <th class="px-4 py-3 font-semibold">Done</th>
                            <th class="px-4 py-3 font-semibold">In Review</th>
                            <th class="px-4 py-3 font-semibold">Overdue</th>
                            <th class="px-4 py-3 font-semibold">Progress</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($analytics['section_rows'] as $row)
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">
                                    <a href="{{ route('projects.sections.show', [$project, $row['section']]) }}" class="hover:text-accent hover:underline">
                                        {{ $row['section']->name }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-muted">{{ $row['members_count'] }}</td>
                                <td class="px-4 py-3 text-ink">{{ $row['total'] }}</td>
                                <td class="px-4 py-3 text-emerald-700 font-medium">{{ $row['done'] }}</td>
                                <td class="px-4 py-3 text-rose-700 font-medium">{{ $row['in_review'] }}</td>
                                <td class="px-4 py-3 {{ $row['overdue'] > 0 ? 'text-rose-700 font-bold' : 'text-muted' }}">{{ $row['overdue'] }}</td>
                                <td class="px-4 py-3 font-bold text-ink">
                                    {{ $row['percentage'] !== null ? $row['percentage'].'%' : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-xs text-muted">No work sections yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Member Workload --}}
        <section class="lg:col-span-5 bg-surface border border-line rounded-2xl p-5 space-y-4">
            <h3 class="text-base font-semibold text-ink">Member Workload</h3>
            @php $maxLoad = max(1, (int) $analytics['member_workload']->max('total')); @endphp
            <div class="space-y-3.5">
                @foreach($analytics['member_workload'] as $row)
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-ink">{{ $row['user']->name }}</span>
                            <span class="text-muted">
                                <strong class="text-ink">{{ $row['active'] }}</strong> active • {{ $row['done'] }} done
                                @if($row['overdue'] > 0)
                                    • <span class="text-rose-700 font-semibold">{{ $row['overdue'] }} overdue</span>
                                @endif
                            </span>
                        </div>
                        <div class="h-2.5 rounded-full bg-paper border border-line overflow-hidden">
                            <div class="h-full bg-violet-500/75 rounded-full" style="width: {{ round(($row['total'] / $maxLoad) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- Bottom Row: Review Queue Preview, Upcoming Deadlines, Recent Activity --}}
    <div class="grid lg:grid-cols-3 gap-6">
        <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-ink">Review Queue</h3>
                <a href="{{ route('projects.reviews.index', $project) }}" class="text-xs font-semibold text-accent hover:underline">Open Queue →</a>
            </div>
            @forelse($pendingQueue as $sub)
                <a href="{{ route('submissions.show', $sub) }}" class="block p-3 rounded-xl bg-note-pink/45 border border-rose-300 hover:bg-note-pink/70 transition">
                    <div class="text-sm font-semibold text-ink">{{ $sub->task->title }}</div>
                    <div class="text-xs text-muted mt-0.5">
                        Submitted by {{ $sub->submitter->name }} • {{ $sub->submitted_at->diffForHumans() }}
                    </div>
                </a>
            @empty
                <p class="text-xs text-muted py-4">No pending submissions waiting for review.</p>
            @endforelse
        </section>

        <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
            <h3 class="text-sm font-semibold text-ink">Upcoming Deadlines</h3>
            @forelse($analytics['upcoming_deadlines'] as $task)
                <a href="{{ route('tasks.show', $task) }}" class="block p-3 rounded-xl border border-line bg-paper/40 hover:border-accent/50 transition">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-ink truncate">{{ $task->title }}</span>
                        <span class="{{ $task->isOverdue() ? 'text-rose-700 font-bold' : 'text-muted' }}">{{ $task->deadline->format('d M') }}</span>
                    </div>
                    <div class="text-[11px] text-muted mt-0.5">{{ $task->assignee->name }} • {{ $task->workSection->name }}</div>
                </a>
            @empty
                <p class="text-xs text-muted py-4">No upcoming task deadlines.</p>
            @endforelse
        </section>

        <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-ink">Recent Project Activity</h3>
                <a href="{{ route('projects.activity', $project) }}" class="text-xs font-semibold text-accent hover:underline">View all</a>
            </div>
            <div class="space-y-2.5">
                @forelse($recentActivities as $act)
                    <div class="text-xs border-l-2 border-amber-300 pl-3">
                        <p class="text-ink">{{ $act->description }}</p>
                        <p class="text-muted">{{ $act->created_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="text-xs text-muted py-4">No activity recorded yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
