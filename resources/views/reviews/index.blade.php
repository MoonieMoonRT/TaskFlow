@extends('layouts.app')

@section('title', 'Review Queue — '.$project->name)
@section('header', 'Review Queue (Owner)')

@section('content')
<x-project-nav :project="$project" :is-owner="true" :pending-reviews-count="$pendingSubmissions->count()" />

<div class="space-y-8">
    <section class="bg-surface border border-line rounded-2xl overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-ink">Pending Submissions</h3>
                <p class="text-xs text-muted">Inspect PNG evidence and approve or request revisions.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-note-pink border border-rose-300 text-ink">
                {{ $pendingSubmissions->count() }} awaiting review
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-paper/70 border-b border-line text-xs uppercase tracking-wider text-muted">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Task</th>
                        <th class="px-4 py-3 font-semibold">Work Section</th>
                        <th class="px-4 py-3 font-semibold">Submitted By</th>
                        <th class="px-4 py-3 font-semibold">Submitted At</th>
                        <th class="px-4 py-3 font-semibold">Submission Age</th>
                        <th class="px-4 py-3 font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($pendingSubmissions as $sub)
                        <tr class="hover:bg-paper/35">
                            <td class="px-4 py-3 font-medium text-ink">
                                <a href="{{ route('tasks.show', $sub->task) }}" class="hover:text-accent hover:underline">{{ $sub->task->title }}</a>
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $sub->task->workSection->name }}</td>
                            <td class="px-4 py-3 text-ink">{{ $sub->submitter->name }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $sub->submitted_at->format('d M Y, H:i') }}</td>
                            <td class="px-4 py-3 text-xs font-medium text-rose-800">{{ $sub->submitted_at->diffForHumans(null, true) }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('submissions.show', $sub) }}" class="inline-block px-3.5 py-1.5 rounded-xl bg-accent text-white text-xs font-semibold hover:bg-accent-hover">
                                    Review
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-muted">
                                No pending submissions right now.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="bg-surface border border-line rounded-2xl overflow-hidden">
        <div class="px-5 py-4 border-b border-line">
            <h3 class="text-base font-semibold text-ink">Recently Reviewed</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-paper/70 border-b border-line text-xs uppercase tracking-wider text-muted">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Task</th>
                        <th class="px-4 py-3 font-semibold">Submitted By</th>
                        <th class="px-4 py-3 font-semibold">Decision</th>
                        <th class="px-4 py-3 font-semibold">Evidence</th>
                        <th class="px-4 py-3 font-semibold text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($reviewedSubmissions as $sub)
                        <tr>
                            <td class="px-4 py-3 font-medium text-ink">{{ $sub->task->title }}</td>
                            <td class="px-4 py-3 text-muted">{{ $sub->submitter->name }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$sub->status" /></td>
                            <td class="px-4 py-3 text-xs">
                                @if($sub->hasAvailableEvidence())
                                    <span class="text-amber-800 font-medium">Stored ({{ $sub->formattedEvidenceSize() }})</span>
                                @else
                                    <span class="text-muted">Evidence deleted</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('submissions.show', $sub) }}" class="px-3 py-1 rounded-lg border border-line bg-paper text-xs font-medium text-ink hover:bg-stone-200/70">
                                    Open
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-xs text-muted">No reviewed submissions yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
