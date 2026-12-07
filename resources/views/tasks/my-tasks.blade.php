@extends('layouts.app')

@section('title', 'My Tasks')
@section('header', 'My Tasks')

@section('content')
<div class="space-y-6">
    <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-ink">All Tasks Assigned to You</h2>
                <p class="text-xs text-muted">{{ $tasks->count() }} matching tasks across your projects.</p>
            </div>
            <div class="inline-flex rounded-xl border border-line bg-paper p-1 self-start">
                <a href="{{ route('tasks.my', array_merge(request()->except('view'), ['view' => 'table'])) }}"
                   class="px-3 py-1 rounded-lg text-xs font-semibold {{ $viewMode === 'table' ? 'bg-surface text-ink shadow-2xs' : 'text-muted hover:text-ink' }}">
                    Table List
                </a>
                <a href="{{ route('tasks.my', array_merge(request()->except('view'), ['view' => 'board'])) }}"
                   class="px-3 py-1 rounded-lg text-xs font-semibold {{ $viewMode === 'board' ? 'bg-surface text-ink shadow-2xs' : 'text-muted hover:text-ink' }}">
                    Status Board
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('tasks.my') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <div class="lg:col-span-2">
                <label for="mytasks-q" class="sr-only">Search</label>
                <input id="mytasks-q" name="q" type="search" value="{{ request('q') }}" placeholder="Search by title or description..."
                       class="w-full px-3 py-2 rounded-xl border border-line bg-paper/50 text-sm">
            </div>
            <div>
                <label for="mytasks-project" class="sr-only">Project</label>
                <select id="mytasks-project" name="project_id" class="w-full px-3 py-2 rounded-xl border border-line bg-paper/50 text-sm">
                    <option value="">All Projects</option>
                    @foreach($projects as $project)
                        <option value="{{ $project->id }}" @selected(request('project_id') == $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="mytasks-status" class="sr-only">Status</label>
                <select id="mytasks-status" name="status" class="w-full px-3 py-2 rounded-xl border border-line bg-paper/50 text-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="mytasks-due" class="sr-only">Deadline</label>
                <select id="mytasks-due" name="due" class="w-full px-3 py-2 rounded-xl border border-line bg-paper/50 text-sm">
                    <option value="">Any Deadline</option>
                    <option value="overdue" @selected(request('due') === 'overdue')>Overdue Only</option>
                    <option value="soon" @selected(request('due') === 'soon')>Due Within 3 Days</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover cursor-pointer">Apply</button>
                @if(request()->hasAny(['q', 'project_id', 'status', 'priority', 'due']))
                    <a href="{{ route('tasks.my', ['view' => $viewMode]) }}" class="px-3 py-2 rounded-xl border border-line text-sm text-muted hover:text-ink">Clear</a>
                @endif
            </div>
        </form>
    </div>

    @if($viewMode === 'board')
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            @foreach($statuses as $status)
                @php $colTasks = $tasks->where('status', $status); @endphp
                <div class="rounded-2xl border border-line bg-surface p-4 space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-line">
                        <x-status-badge :status="$status" />
                        <span class="text-xs font-semibold text-muted">{{ $colTasks->count() }}</span>
                    </div>
                    <div class="space-y-3">
                        @forelse($colTasks as $task)
                            <a href="{{ route('tasks.show', $task) }}" class="block rounded-xl border p-3.5 sticky-note-card hover:scale-[1.01] transition {{ $status->noteClasses() }}">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <x-priority-badge :priority="$task->priority" />
                                    @if($task->isOverdue())
                                        <span class="text-[11px] font-bold text-rose-800">OVERDUE</span>
                                    @endif
                                </div>
                                <h3 class="font-semibold text-sm text-ink">{{ $task->title }}</h3>
                                <p class="mt-1 text-xs text-ink/75">{{ $task->workSection->project->name }} • {{ $task->workSection->name }}</p>
                                @if($task->deadline)
                                    <p class="mt-2 text-xs font-medium {{ $task->isOverdue() ? 'text-rose-800' : 'text-ink/70' }}">
                                        Due {{ $task->deadline->format('d M Y') }}
                                    </p>
                                @endif
                            </a>
                        @empty
                            <p class="text-xs text-muted py-4 text-center">No tasks</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-surface border border-line rounded-2xl overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-paper/70 border-b border-line text-xs uppercase tracking-wider text-muted">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Task</th>
                        <th class="px-4 py-3 font-semibold">Project</th>
                        <th class="px-4 py-3 font-semibold">Work Section</th>
                        <th class="px-4 py-3 font-semibold">Priority</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Deadline</th>
                        <th class="px-4 py-3 font-semibold text-right">Quick Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($tasks as $task)
                        <tr class="hover:bg-paper/35 transition">
                            <td class="px-4 py-3 font-medium text-ink">
                                <a href="{{ route('tasks.show', $task) }}" class="hover:text-accent hover:underline">{{ $task->title }}</a>
                            </td>
                            <td class="px-4 py-3 text-ink">{{ $task->workSection->project->name }}</td>
                            <td class="px-4 py-3 text-muted">{{ $task->workSection->name }}</td>
                            <td class="px-4 py-3"><x-priority-badge :priority="$task->priority" /></td>
                            <td class="px-4 py-3"><x-status-badge :status="$task->status" /></td>
                            <td class="px-4 py-3 text-xs">
                                @if($task->deadline)
                                    <span class="{{ $task->isOverdue() ? 'text-rose-700 font-semibold' : 'text-muted' }}">
                                        {{ $task->deadline->format('d M Y') }}
                                        @if($task->isOverdue()) • Overdue @endif
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('tasks.show', $task) }}" class="inline-block px-3 py-1 rounded-lg border border-line bg-paper text-xs font-medium text-ink hover:bg-stone-200/70">
                                    Open
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-muted">
                                No tasks found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
