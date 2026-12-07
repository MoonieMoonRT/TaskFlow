@extends('layouts.app')

@section('title', $task->title)
@section('header', 'Task Detail')

@section('content')
<x-project-nav :project="$project" :is-owner="$isOwner" />

<div class="grid lg:grid-cols-12 gap-6">
    {{-- Main Left Column --}}
    <div class="lg:col-span-8 space-y-6">
        {{-- Task Header Card --}}
        <section class="rounded-2xl border p-6 sticky-note-card space-y-4 {{ $task->status->noteClasses() }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$task->status" />
                    <x-priority-badge :priority="$task->priority" />
                    @if($task->isOverdue())
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-600 text-white">OVERDUE</span>
                    @endif
                </div>
                <span class="text-xs text-ink/75">
                    Section: <a href="{{ route('projects.sections.show', [$project, $section]) }}" class="font-semibold underline">{{ $section->name }}</a>
                </span>
            </div>

            <h2 class="text-2xl font-bold text-ink">{{ $task->title }}</h2>

            @if($task->description)
                <p class="text-sm text-ink/90 whitespace-pre-line leading-relaxed">{{ $task->description }}</p>
            @endif

            <div class="pt-3 border-t border-ink/15 flex flex-wrap items-center justify-between gap-3 text-xs text-ink/80">
                <div class="flex flex-wrap gap-4">
                    <span>Assignee: <strong class="text-ink">{{ $task->assignee->name }}</strong></span>
                    <span>Creator: <strong class="text-ink">{{ $task->creator->name }}</strong></span>
                    <span>Deadline: <strong class="{{ $task->isOverdue() ? 'text-rose-800' : 'text-ink' }}">{{ $task->deadline?->format('d M Y') ?? 'None' }}</strong></span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if(in_array($task->status->value, ['to_do', 'in_progress'], true) && auth()->user()->can('updateStatus', $task))
                        <form method="POST" action="{{ route('tasks.status', $task) }}">
                            @csrf
                            @method('PATCH')
                            @php $target = $task->status->value === 'to_do' ? 'in_progress' : 'to_do'; @endphp
                            <input type="hidden" name="status" value="{{ $target }}">
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-surface border border-ink/20 text-xs font-semibold text-ink hover:bg-paper cursor-pointer">
                                {{ $target === 'in_progress' ? 'Start Working (In Progress)' : 'Move Back to To Do' }}
                            </button>
                        </form>
                    @endif

                    @can('reopen', $task)
                        <form method="POST" action="{{ route('tasks.reopen', $task) }}" data-confirm="Reopen this completed task and move it back to In Progress?">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-surface border border-amber-400 text-xs font-semibold text-ink hover:bg-note-yellow cursor-pointer">
                                Reopen Task
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        </section>

        {{-- Submit Task + PNG Evidence (Assignee Only when To Do or In Progress) --}}
        @can('submit', $task)
            <section class="bg-surface border-2 border-accent/40 rounded-2xl p-6 space-y-4">
                <div>
                    <h3 class="text-base font-bold text-ink">Submit Work for Owner Review</h3>
                    <p class="text-xs text-muted mt-0.5">
                        Upload one valid PNG screenshot/evidence (max 2 MB). Task status will automatically transition to <strong>In Review</strong>.
                    </p>
                </div>

                <form method="POST" action="{{ route('tasks.submissions.store', $task) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label for="evidence-file-input" class="block text-sm font-medium text-ink mb-1">PNG Evidence <span class="text-rose-600">*</span></label>
                        <input id="evidence-file-input" name="evidence" type="file" accept="image/png,.png" required
                               class="block w-full text-sm text-ink file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-note-yellow file:text-ink hover:file:bg-amber-200 cursor-pointer">
                        <div id="evidence-preview-wrapper" class="hidden mt-3 p-3 rounded-xl bg-paper border border-line">
                            <img id="evidence-preview-image" alt="Selected PNG preview" class="max-h-56 rounded-lg border border-line">
                            <p id="evidence-preview-meta" class="text-xs text-muted mt-2"></p>
                        </div>
                    </div>

                    <div>
                        <label for="submission-note" class="block text-sm font-medium text-ink mb-1">Submission note</label>
                        <textarea id="submission-note" name="note" rows="3" placeholder="Summarize what was completed..."
                                  class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">{{ old('note') }}</textarea>
                    </div>

                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition cursor-pointer">
                        Submit Task for Review
                    </button>
                </form>
            </section>
        @endcan

        @if($task->status->value === 'in_review')
            <div class="rounded-2xl bg-note-pink/60 border border-rose-300 p-4 flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm text-ink">
                    <strong>In Review:</strong> Waiting for the Project Owner to review the latest submission.
                </div>
                @if($isOwner && $task->submissions->first())
                    <a href="{{ route('submissions.show', $task->submissions->first()) }}" class="px-4 py-2 rounded-xl bg-accent text-white text-xs font-semibold hover:bg-accent-hover">
                        Open Review Detail →
                    </a>
                @endif
            </div>
        @endif

        {{-- Checklists --}}
        <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
            <h3 class="text-base font-semibold text-ink">Checklist ({{ $task->checklists->where('is_completed', true)->count() }}/{{ $task->checklists->count() }})</h3>

            <ul class="space-y-2">
                @forelse($task->checklists as $item)
                    <li class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-paper/50 border border-line">
                        <div class="flex items-center gap-3 min-w-0">
                            @can('manageChecklist', $task)
                                <form method="POST" action="{{ route('tasks.checklists.toggle', [$task, $item]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" aria-label="Toggle {{ $item->title }}"
                                            class="w-5 h-5 rounded border flex items-center justify-center text-xs cursor-pointer {{ $item->is_completed ? 'bg-emerald-600 border-emerald-700 text-white' : 'bg-surface border-line' }}">
                                        {{ $item->is_completed ? '✓' : '' }}
                                    </button>
                                </form>
                            @else
                                <span class="w-5 h-5 rounded border flex items-center justify-center text-xs {{ $item->is_completed ? 'bg-emerald-600 border-emerald-700 text-white' : 'bg-surface border-line' }}">
                                    {{ $item->is_completed ? '✓' : '' }}
                                </span>
                            @endcan
                            <span class="text-sm {{ $item->is_completed ? 'line-through text-muted' : 'text-ink' }}">{{ $item->title }}</span>
                        </div>
                        @can('manageChecklist', $task)
                            <form method="POST" action="{{ route('tasks.checklists.destroy', [$task, $item]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-muted hover:text-rose-700 cursor-pointer">Remove</button>
                            </form>
                        @endcan
                    </li>
                @empty
                    <li class="text-xs text-muted">No checklist items yet.</li>
                @endforelse
            </ul>

            @can('manageChecklist', $task)
                <form method="POST" action="{{ route('tasks.checklists.store', $task) }}" class="flex gap-2">
                    @csrf
                    <label for="checklist-title" class="sr-only">New checklist item</label>
                    <input id="checklist-title" name="title" type="text" required placeholder="Add checklist item..."
                           class="flex-1 px-3 py-2 rounded-xl border border-line bg-paper/40 text-sm">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ink text-white text-xs font-semibold hover:opacity-90 cursor-pointer">Add</button>
                </form>
            @endcan
        </section>

        {{-- Submission History (Append-Only) --}}
        <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
            <h3 class="text-base font-semibold text-ink">Submission History ({{ $task->submissions->count() }})</h3>
            @forelse($task->submissions as $sub)
                <div class="p-4 rounded-xl border border-line bg-paper/40 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-status-badge :status="$sub->status" />
                            <span class="text-xs text-muted">by <strong class="text-ink">{{ $sub->submitter->name }}</strong></span>
                        </div>
                        <span class="text-xs text-muted">{{ $sub->submitted_at->format('d M Y, H:i') }}</span>
                    </div>

                    @if($sub->note)
                        <p class="text-sm text-ink">{{ $sub->note }}</p>
                    @endif

                    @if($sub->review_note)
                        <div class="p-3 rounded-lg bg-surface border border-line text-xs">
                            <span class="font-semibold text-ink">Review Note ({{ $sub->reviewer?->name ?? 'Owner' }}):</span>
                            <span class="text-muted">{{ $sub->review_note }}</span>
                        </div>
                    @endif

                    <div class="pt-2 border-t border-line flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="text-muted">
                            File: <span class="font-mono text-ink">{{ $sub->evidence_original_name }}</span> ({{ $sub->formattedEvidenceSize() }})
                        </div>
                        <div class="flex items-center gap-2">
                            @if($sub->hasAvailableEvidence())
                                @can('downloadEvidence', $sub)
                                    <a href="{{ route('submissions.evidence.download', $sub) }}" class="px-2.5 py-1 rounded-lg bg-surface border border-line font-medium text-ink hover:bg-paper">
                                        Download PNG
                                    </a>
                                @endcan
                            @else
                                <span class="px-2 py-0.5 rounded bg-stone-200 text-muted font-medium">
                                    Evidence deleted {{ $sub->evidence_deleted_at?->format('d M Y') }}
                                </span>
                            @endif

                            @if($isOwner)
                                <a href="{{ route('submissions.show', $sub) }}" class="px-2.5 py-1 rounded-lg bg-note-pink border border-rose-300 font-semibold text-ink">
                                    Review Detail
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-xs text-muted">No submissions recorded for this task yet.</p>
            @endforelse
        </section>

        {{-- Comments --}}
        <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
            <h3 class="text-base font-semibold text-ink">Comments ({{ $task->comments->count() }})</h3>
            <div class="space-y-3">
                @forelse($task->comments as $comment)
                    <div class="p-3.5 rounded-xl bg-paper/50 border border-line space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-ink">{{ $comment->user->name }}</span>
                            <span class="text-muted">{{ $comment->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-sm text-ink whitespace-pre-line">{{ $comment->comment }}</p>
                    </div>
                @empty
                    <p class="text-xs text-muted">No comments yet.</p>
                @endforelse
            </div>

            @can('comment', $task)
                <form method="POST" action="{{ route('tasks.comments.store', $task) }}" class="space-y-2.5 pt-2 border-t border-line">
                    @csrf
                    <label for="task-comment" class="block text-xs font-semibold text-ink">Add comment</label>
                    <textarea id="task-comment" name="comment" rows="2" required placeholder="Share an update or question..."
                              class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm"></textarea>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ink text-white text-xs font-semibold hover:opacity-90 cursor-pointer">
                        Post Comment
                    </button>
                </form>
            @endcan
        </section>
    </div>

    {{-- Right Sidebar: Edit Task + Activity Log --}}
    <div class="lg:col-span-4 space-y-6">
        @can('update', $task)
            <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
                <h3 class="text-sm font-semibold text-ink">Edit Task</h3>
                <form method="POST" action="{{ route('tasks.update', $task) }}" class="space-y-3">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit-task-title" class="block text-xs font-medium text-ink mb-1">Title</label>
                        <input id="edit-task-title" name="title" type="text" value="{{ old('title', $task->title) }}" required
                               class="w-full px-3 py-2 rounded-xl border border-line bg-paper/40 text-sm">
                    </div>

                    <div>
                        <label for="edit-task-desc" class="block text-xs font-medium text-ink mb-1">Description</label>
                        <textarea id="edit-task-desc" name="description" rows="3"
                                  class="w-full px-3 py-2 rounded-xl border border-line bg-paper/40 text-sm">{{ old('description', $task->description) }}</textarea>
                    </div>

                    <div>
                        <label for="edit-task-assignee" class="block text-xs font-medium text-ink mb-1">Assignee (Section Member)</label>
                        <select id="edit-task-assignee" name="assignee_id" required class="w-full px-3 py-2 rounded-xl border border-line bg-paper/40 text-sm">
                            @foreach($section->members as $member)
                                <option value="{{ $member->id }}" @selected(old('assignee_id', $task->assignee_id) == $member->id)>{{ $member->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="edit-task-priority" class="block text-xs font-medium text-ink mb-1">Priority</label>
                            <select id="edit-task-priority" name="priority" required class="w-full px-3 py-2 rounded-xl border border-line bg-paper/40 text-sm">
                                @foreach($priorities as $pr)
                                    <option value="{{ $pr->value }}" @selected(old('priority', $task->priority->value) === $pr->value)>{{ $pr->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="edit-task-deadline" class="block text-xs font-medium text-ink mb-1">Deadline</label>
                            <input id="edit-task-deadline" name="deadline" type="date" value="{{ old('deadline', $task->deadline?->format('Y-m-d')) }}"
                                   class="w-full px-3 py-2 rounded-xl border border-line bg-paper/40 text-sm">
                        </div>
                    </div>

                    <button type="submit" class="w-full px-4 py-2 rounded-xl bg-accent text-white text-xs font-semibold hover:bg-accent-hover cursor-pointer">
                        Save Task Changes
                    </button>
                </form>

                @can('delete', $task)
                    <form method="POST" action="{{ route('tasks.destroy', $task) }}" data-confirm="Remove this task?" class="pt-3 border-t border-line">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full px-4 py-2 rounded-xl border border-rose-300 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                            Remove Task
                        </button>
                    </form>
                @endcan
            </section>
        @endcan

        <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
            <h3 class="text-sm font-semibold text-ink">Task Activity</h3>
            <div class="space-y-3">
                @forelse($task->activities as $act)
                    <div class="text-xs border-l-2 border-amber-300 pl-3 space-y-0.5">
                        <p class="text-ink">{{ $act->description }}</p>
                        <p class="text-muted">{{ $act->created_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="text-xs text-muted">No task activities yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
