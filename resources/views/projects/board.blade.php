@extends('layouts.app')

@section('title', 'Board — '.$project->name)
@section('header', 'Project Board')

@section('content')
<x-project-nav :project="$project" :is-owner="$isOwner" />

<div class="space-y-5">
    <div class="bg-surface border border-line rounded-2xl p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <form method="GET" action="{{ route('projects.board', $project) }}" class="flex-1 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
            <div>
                <label for="board-q" class="sr-only">Search tasks</label>
                <input id="board-q" name="q" type="search" value="{{ request('q') }}" placeholder="Search tasks..."
                       class="w-full px-3 py-1.5 rounded-xl border border-line bg-paper/50 text-sm">
            </div>
            <div>
                <label for="board-section" class="sr-only">Work Section</label>
                <select id="board-section" name="section_id" class="w-full px-3 py-1.5 rounded-xl border border-line bg-paper/50 text-sm">
                    <option value="">All Sections</option>
                    @foreach($project->workSections as $sec)
                        <option value="{{ $sec->id }}" @selected(request('section_id') == $sec->id)>{{ $sec->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="board-assignee" class="sr-only">Assignee</label>
                <select id="board-assignee" name="assignee_id" class="w-full px-3 py-1.5 rounded-xl border border-line bg-paper/50 text-sm">
                    <option value="">All Assignees</option>
                    @foreach($project->members as $member)
                        <option value="{{ $member->id }}" @selected(request('assignee_id') == $member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="board-priority" class="sr-only">Priority</label>
                <select id="board-priority" name="priority" class="w-full px-3 py-1.5 rounded-xl border border-line bg-paper/50 text-sm">
                    <option value="">All Priorities</option>
                    @foreach($priorities as $pr)
                        <option value="{{ $pr->value }}" @selected(request('priority') === $pr->value)>{{ $pr->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-3 py-1.5 rounded-xl bg-ink text-white text-sm font-semibold hover:opacity-90 cursor-pointer">Filter</button>
                @if(request()->hasAny(['q', 'section_id', 'assignee_id', 'priority']))
                    <a href="{{ route('projects.board', $project) }}" class="px-3 py-1.5 rounded-xl border border-line text-sm text-muted hover:text-ink">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <p class="text-xs text-muted px-1">
        Workflow rule: Tasks enter <strong class="text-ink">In Review</strong> only via valid PNG submission and become <strong class="text-ink">Done</strong> only after Owner approval.
    </p>

    <div class="flex lg:grid lg:grid-cols-4 gap-4 overflow-x-auto pb-2">
        @foreach($columns as $column)
            @php
                $status = $column['status'];
                $tasks = $column['tasks'];
            @endphp
            <div class="min-w-[280px] lg:min-w-0 flex-1 bg-surface border border-line rounded-2xl p-4 flex flex-col gap-3">
                <div class="flex items-center justify-between pb-2.5 border-b border-line">
                    <x-status-badge :status="$status" />
                    <span class="text-xs font-bold text-muted">{{ $tasks->count() }}</span>
                </div>

                <div class="space-y-3">
                    @forelse($tasks as $task)
                        <div class="rounded-xl border p-3.5 sticky-note-card space-y-2.5 {{ $status->noteClasses() }}">
                            <div class="flex items-center justify-between gap-2">
                                <x-priority-badge :priority="$task->priority" />
                                @if($task->isOverdue())
                                    <span class="px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold">OVERDUE</span>
                                @endif
                            </div>

                            <div>
                                <a href="{{ route('tasks.show', $task) }}" class="font-semibold text-sm text-ink hover:text-accent hover:underline block">
                                    {{ $task->title }}
                                </a>
                                <p class="text-[11px] text-ink/75 mt-0.5">{{ $task->workSection->name }}</p>
                            </div>

                            <div class="flex items-center justify-between text-xs text-ink/80 pt-1">
                                <span class="font-medium truncate max-w-[140px]">{{ $task->assignee->name }}</span>
                                @if($task->deadline)
                                    <span class="{{ $task->isOverdue() ? 'text-rose-800 font-semibold' : '' }}">{{ $task->deadline->format('d M') }}</span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between pt-2 border-t border-ink/10 text-[11px] text-ink/75">
                                <div class="flex items-center gap-2.5">
                                    @if($task->comments_count > 0)
                                        <span>💬 {{ $task->comments_count }}</span>
                                    @endif
                                    @if($task->checklists_count > 0)
                                        <span>☑ {{ $task->checklists_count }}</span>
                                    @endif
                                </div>

                                @if(in_array($status->value, ['to_do', 'in_progress'], true) && auth()->user()->can('updateStatus', $task))
                                    @php $nextStatus = $status->value === 'to_do' ? 'in_progress' : 'to_do'; @endphp
                                    <form method="POST" action="{{ route('tasks.status', $task) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $nextStatus }}">
                                        <button type="submit" class="px-2 py-0.5 rounded bg-surface/85 border border-ink/15 text-[11px] font-semibold text-ink hover:bg-surface cursor-pointer">
                                            {{ $nextStatus === 'in_progress' ? 'Start →' : '← To Do' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-muted border border-dashed border-line rounded-xl">
                            No tasks in {{ $status->label() }}
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
