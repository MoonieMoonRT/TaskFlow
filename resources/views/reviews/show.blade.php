@extends('layouts.app')

@section('title', 'Review Submission — '.$task->title)
@section('header', 'Review Submission')

@section('content')
<x-project-nav :project="$project" :is-owner="true" />

<div class="grid lg:grid-cols-12 gap-6">
    {{-- Left: PNG Preview + Evidence Handling --}}
    <div class="lg:col-span-7 space-y-6">
        <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-semibold text-ink">Evidence Preview</h3>
                <span class="font-mono text-xs text-muted">
                    {{ $submission->evidence_original_name }} • {{ $submission->formattedEvidenceSize() }}
                </span>
            </div>

            @if($submission->hasAvailableEvidence())
                <div class="rounded-xl border border-line bg-paper p-3 flex items-center justify-center">
                    <img src="{{ route('submissions.evidence.preview', $submission) }}"
                         alt="PNG evidence for {{ $task->title }}"
                         class="max-h-[480px] w-auto rounded-lg shadow-xs">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <a href="{{ route('submissions.evidence.download', $submission) }}"
                       class="px-4 py-2 rounded-xl bg-surface border border-line text-xs font-semibold text-ink hover:bg-paper transition">
                        Download PNG (Keeps File)
                    </a>
                    <span class="text-xs text-muted">Downloading never automatically deletes the evidence file.</span>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-line bg-paper/70 p-10 text-center space-y-2">
                    <span class="inline-block px-3 py-1 rounded-full bg-stone-200 text-xs font-semibold text-muted">Evidence deleted</span>
                    <p class="text-sm text-ink font-medium">The physical PNG file was deleted from private storage.</p>
                    <p class="text-xs text-muted">
                        Deleted on {{ $submission->evidence_deleted_at?->format('d M Y, H:i') }}
                        @if($submission->evidenceDeletedBy) by {{ $submission->evidenceDeletedBy->name }} @endif.
                        All submission metadata remains preserved.
                    </p>
                </div>
            @endif
        </section>

        {{-- Evidence Lifecycle Options AFTER Approve --}}
        @if($submission->isApproved() && $submission->hasAvailableEvidence() && $canDeleteEvidence)
            <section class="bg-note-sage/55 border border-emerald-300 rounded-2xl p-5 sticky-note-card space-y-3">
                <h3 class="text-base font-semibold text-ink">Approved Evidence Cleanup</h3>
                <p class="text-xs text-ink/85 leading-relaxed">
                    This submission is approved. To keep storage lean, you may download the PNG first and then delete it, delete it immediately without downloading, or keep it temporarily.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ route('submissions.evidence.download', $submission) }}"
                       class="px-4 py-2 rounded-xl bg-surface border border-emerald-400 text-xs font-semibold text-ink hover:bg-paper">
                        1. Download PNG
                    </a>

                    <form method="POST" action="{{ route('submissions.evidence.destroy', $submission) }}"
                          data-confirm="Permanently delete this PNG evidence file? Submission metadata will be preserved.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-700 text-white text-xs font-semibold hover:bg-rose-800 cursor-pointer">
                            Delete Evidence File
                        </button>
                    </form>

                    <span class="text-xs text-muted">Or leave this page to keep it temporarily (still uses storage).</span>
                </div>
            </section>
        @endif
    </div>

    {{-- Right: Task Info, Decision Actions, History --}}
    <div class="lg:col-span-5 space-y-6">
        <section class="bg-surface border border-line rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between">
                <x-status-badge :status="$submission->status" />
                <span class="text-xs text-muted">{{ $submission->submitted_at->format('d M Y, H:i') }}</span>
            </div>

            <div>
                <h2 class="text-lg font-bold text-ink">
                    <a href="{{ route('tasks.show', $task) }}" class="hover:text-accent hover:underline">{{ $task->title }}</a>
                </h2>
                <p class="text-xs text-muted mt-0.5">
                    Submitted by <strong class="text-ink">{{ $submission->submitter->name }}</strong> ({{ $submission->submitter->public_id }})
                </p>
            </div>

            @if($submission->note)
                <div class="p-3.5 rounded-xl bg-paper/70 border border-line">
                    <p class="text-xs font-semibold text-muted mb-1">Assignee Note</p>
                    <p class="text-sm text-ink whitespace-pre-line">{{ $submission->note }}</p>
                </div>
            @endif

            @if($submission->review_note)
                <div class="p-3.5 rounded-xl bg-note-yellow/45 border border-amber-300">
                    <p class="text-xs font-semibold text-amber-950 mb-1">Review Note</p>
                    <p class="text-sm text-ink">{{ $submission->review_note }}</p>
                </div>
            @endif

            @if($isSelfSubmission && $submission->isPending())
                <div class="p-3.5 rounded-xl bg-note-pink/60 border border-rose-300 text-xs text-rose-950">
                    <strong>Self-review blocked:</strong> You submitted this task as its Assignee, so you cannot approve or review your own submission under MVP rules.
                </div>
            @endif

            @if($canReview)
                <div class="pt-3 border-t border-line space-y-4">
                    <form method="POST" action="{{ route('submissions.approve', $submission) }}" class="space-y-2.5">
                        @csrf
                        <label for="approve-note" class="block text-xs font-medium text-ink">Approval note (optional)</label>
                        <input id="approve-note" name="review_note" type="text" placeholder="Great work, looks good!"
                               class="w-full px-3 py-2 rounded-xl border border-line bg-paper/40 text-sm">
                        <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800 transition cursor-pointer">
                            ✓ Approve & Mark Task Done
                        </button>
                    </form>

                    <form method="POST" action="{{ route('submissions.revision', $submission) }}" class="space-y-2.5 pt-3 border-t border-line">
                        @csrf
                        <label for="revision-note" class="block text-xs font-semibold text-ink">Revision reason <span class="text-rose-600">*</span></label>
                        <textarea id="revision-note" name="review_note" rows="3" required placeholder="Explain what needs to be fixed..."
                                  class="w-full px-3 py-2 rounded-xl border border-rose-300 bg-paper/40 text-sm">{{ old('review_note') }}</textarea>
                        <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-note-yellow border border-amber-400 text-ink text-sm font-semibold hover:bg-amber-200 transition cursor-pointer">
                            ↺ Request Revision
                        </button>
                    </form>
                </div>
            @endif
        </section>

        <section class="bg-surface border border-line rounded-2xl p-5 space-y-3">
            <h3 class="text-sm font-semibold text-ink">All Submissions for This Task ({{ $history->count() }})</h3>
            <div class="space-y-2.5">
                @foreach($history as $item)
                    <a href="{{ route('submissions.show', $item) }}"
                       class="block p-3 rounded-xl border {{ $item->id === $submission->id ? 'border-accent bg-note-yellow/35' : 'border-line bg-paper/40 hover:bg-paper' }}">
                        <div class="flex items-center justify-between text-xs">
                            <x-status-badge :status="$item->status" />
                            <span class="text-muted">{{ $item->submitted_at->format('d M Y, H:i') }}</span>
                        </div>
                        <p class="text-xs text-muted mt-1">{{ $item->evidence_original_name }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
