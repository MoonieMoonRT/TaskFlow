@extends('layouts.app')

@section('title', $section->name.' — '.$project->name)
@section('header', 'Work Section Detail')

@section('content')
<x-project-nav :project="$project" :is-owner="$isOwner" />

<div class="space-y-6">
    {{-- Section Header & Metrics --}}
    <div class="bg-surface border border-line rounded-2xl p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-3">
                <h2 class="text-xl font-bold text-ink">{{ $section->name }}</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-note-yellow border border-amber-300 text-ink">
                    Progress: {{ $metrics['percentage'] !== null ? $metrics['percentage'].'%' : '—' }}
                </span>
            </div>
            @if($section->description)
                <p class="text-sm text-muted">{{ $section->description }}</p>
            @endif
            <p class="text-xs text-muted">
                {{ $metrics['total'] }} tasks ({{ $metrics['done'] }} Done, {{ $metrics['in_review'] }} In Review, {{ $metrics['overdue'] }} Overdue)
                @if($section->deadline)
                    • Section Deadline: <strong class="text-ink">{{ $section->deadline->format('d M Y') }}</strong>
                @endif
            </p>
        </div>

        @if($isOwner && ! $project->isArchived())
            <form method="POST" action="{{ route('sections.destroy', $section) }}"
                  data-confirm="Delete this work section? Sections with active tasks cannot be deleted.">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3.5 py-2 rounded-xl border border-rose-300 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                    Delete Section
                </button>
            </form>
        @endif
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        {{-- Left Sidebar: Section Members + Owner Edit Section --}}
        <div class="lg:col-span-4 space-y-6">
            <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
                <h3 class="text-sm font-semibold text-ink">Section Members ({{ $section->members->count() }})</h3>

                <ul class="space-y-2.5">
                    @forelse($section->members as $member)
                        <li class="flex items-center justify-between gap-2 text-xs p-2.5 rounded-xl bg-paper/60 border border-line">
                            <div class="min-w-0">
                                <p class="font-semibold text-ink truncate">{{ $member->name }}</p>
                                <p class="font-mono text-[11px] text-muted">{{ $member->public_id }}</p>
                            </div>
                            @if($isOwner && ! $project->isArchived())
                                <form method="POST" action="{{ route('sections.members.destroy', [$section, $member]) }}"
                                      data-confirm="Remove {{ $member->name }} from this section?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-700 hover:underline font-medium cursor-pointer">Remove</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="text-xs text-muted py-2">No members assigned to this section yet.</li>
                    @endforelse
                </ul>

                @if($isOwner && ! $project->isArchived())
                    <form method="POST" action="{{ route('sections.members.store', $section) }}" class="pt-3 border-t border-line space-y-2.5">
                        @csrf
                        <label for="add-sec-member" class="block text-xs font-semibold text-ink">Assign Project Member</label>
                        @if($availableProjectMembers->isEmpty())
                            <p class="text-xs text-muted">All current project members are already assigned to this section.</p>
                        @else
                            <div class="flex gap-2">
                                <select id="add-sec-member" name="user_id" required class="flex-1 px-3 py-2 rounded-xl border border-line bg-paper/50 text-xs">
                                    <option value="">Select member...</option>
                                    @foreach($availableProjectMembers as $pm)
                                        <option value="{{ $pm->id }}">{{ $pm->name }} ({{ $pm->public_id }})</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-ink text-white text-xs font-semibold hover:opacity-90 cursor-pointer">
                                    Add
                                </button>
                            </div>
                        @endif
                    </form>
                @endif
            </section>

            @if($isOwner && ! $project->isArchived())
                <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
                    <h3 class="text-sm font-semibold text-ink">Edit Section</h3>
                    <form method="POST" action="{{ route('sections.update', $section) }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="edit-sec-name" class="block text-xs font-medium text-ink mb-1">Name</label>
                            <input id="edit-sec-name" name="name" type="text" value="{{ old('name', $section->name) }}" required
                                   class="w-full px-3 py-1.5 rounded-xl border border-line bg-paper/40 text-sm">
                        </div>
                        <div>
                            <label for="edit-sec-desc" class="block text-xs font-medium text-ink mb-1">Description</label>
                            <textarea id="edit-sec-desc" name="description" rows="2"
                                      class="w-full px-3 py-1.5 rounded-xl border border-line bg-paper/40 text-sm">{{ old('description', $section->description) }}</textarea>
                        </div>
                        <div>
                            <label for="edit-sec-deadline" class="block text-xs font-medium text-ink mb-1">Deadline</label>
                            <input id="edit-sec-deadline" name="deadline" type="date" value="{{ old('deadline', $section->deadline?->format('Y-m-d')) }}"
                                   class="w-full px-3 py-1.5 rounded-xl border border-line bg-paper/40 text-sm">
                        </div>
                        <button type="submit" class="px-4 py-1.5 rounded-xl bg-paper border border-line text-xs font-semibold text-ink hover:bg-stone-200/70 cursor-pointer">
                            Update Section
                        </button>
                    </form>
                </section>
            @endif
        </div>

        {{-- Right Area: Create Task + Task List --}}
        <div class="lg:col-span-8 space-y-6">
            @if($canCreateTask)
                <section class="bg-note-yellow/55 border border-amber-300 rounded-2xl p-5 sticky-note-card space-y-4">
                    <h3 class="text-base font-semibold text-ink">Create Task in {{ $section->name }}</h3>

                    @if($section->members->isEmpty())
                        <p class="text-xs text-amber-950">
                            Assign at least one member to this Work Section before creating tasks, since every Task requires a Section Member as Assignee.
                        </p>
                    @else
                        <form method="POST" action="{{ route('sections.tasks.store', $section) }}" class="space-y-3">
                            @csrf
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div class="sm:col-span-2">
                                    <label for="task-title" class="block text-xs font-semibold text-ink mb-1">Task title <span class="text-rose-600">*</span></label>
                                    <input id="task-title" name="title" type="text" value="{{ old('title') }}" required
                                           placeholder="e.g., Implement hero banner responsive layout"
                                           class="w-full px-3.5 py-2 rounded-xl border border-amber-300 bg-surface text-sm">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="task-desc" class="block text-xs font-semibold text-ink mb-1">Description</label>
                                    <textarea id="task-desc" name="description" rows="2"
                                              class="w-full px-3.5 py-2 rounded-xl border border-amber-300 bg-surface text-sm">{{ old('description') }}</textarea>
                                </div>
                                <div>
                                    <label for="task-assignee" class="block text-xs font-semibold text-ink mb-1">Assignee (Section Member) <span class="text-rose-600">*</span></label>
                                    <select id="task-assignee" name="assignee_id" required class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-surface text-sm">
                                        <option value="">Select assignee...</option>
                                        @foreach($section->members as $member)
                                            <option value="{{ $member->id }}" @selected(old('assignee_id') == $member->id)>{{ $member->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label for="task-priority" class="block text-xs font-semibold text-ink mb-1">Priority</label>
                                        <select id="task-priority" name="priority" required class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-surface text-sm">
                                            @foreach(\App\Enums\TaskPriority::cases() as $pr)
                                                <option value="{{ $pr->value }}" @selected(old('priority', 'medium') === $pr->value)>{{ $pr->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="task-deadline" class="block text-xs font-semibold text-ink mb-1">Deadline</label>
                                        <input id="task-deadline" name="deadline" type="date" value="{{ old('deadline') }}"
                                               class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-surface text-sm">
                                    </div>
                                </div>
                            </div>

                            <div class="pt-1 flex justify-end">
                                <button type="submit" class="px-5 py-2 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition cursor-pointer">
                                    + Create Task
                                </button>
                            </div>
                        </form>
                    @endif
                </section>
            @endif

            <section class="bg-surface border border-line rounded-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-line flex items-center justify-between">
                    <h3 class="text-base font-semibold text-ink">Tasks ({{ $section->tasks->count() }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-paper/70 border-b border-line text-xs uppercase tracking-wider text-muted">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Title</th>
                                <th class="px-4 py-3 font-semibold">Assignee</th>
                                <th class="px-4 py-3 font-semibold">Priority</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold">Deadline</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse($section->tasks as $task)
                                <tr class="hover:bg-paper/40 transition">
                                    <td class="px-4 py-3 font-medium text-ink">
                                        <a href="{{ route('tasks.show', $task) }}" class="hover:text-accent hover:underline">{{ $task->title }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-ink">{{ $task->assignee->name }}</td>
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
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-xs text-muted">No tasks in this section yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
