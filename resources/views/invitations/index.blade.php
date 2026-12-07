@extends('layouts.app')

@section('title', 'Invitations')
@section('header', 'Invitation Center')

@section('content')
<div class="space-y-8">
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-ink">Pending Invitations</h2>
                <p class="text-xs text-muted">Accept an invitation to join a project workspace.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-note-yellow border border-amber-300 text-ink">
                {{ $pendingInvitations->count() }} pending
            </span>
        </div>

        @if($pendingInvitations->isEmpty())
            <div class="bg-surface border border-line rounded-2xl p-8 text-center">
                <p class="text-sm font-medium text-ink">No pending invitations</p>
                <p class="mt-1 text-xs text-muted">Share your Public User ID ({{ auth()->user()->public_id }}) with a Project Owner to receive an invitation.</p>
            </div>
        @else
            <div class="grid md:grid-cols-2 gap-4">
                @foreach($pendingInvitations as $invitation)
                    <div class="bg-note-yellow/55 border border-amber-300 rounded-2xl p-5 sticky-note-card flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <x-status-badge :status="$invitation->status" />
                                <span class="text-xs text-muted">{{ $invitation->created_at->diffForHumans() }}</span>
                            </div>
                            <h3 class="text-lg font-bold text-ink">{{ $invitation->project->name }}</h3>
                            <p class="text-sm text-ink/80">
                                Invited by <span class="font-semibold">{{ $invitation->inviter->name }}</span>
                                <span class="font-mono text-xs text-muted">({{ $invitation->inviter->public_id }})</span>
                            </p>
                            @if($invitation->project->description)
                                <p class="text-xs text-muted line-clamp-2">{{ $invitation->project->description }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 pt-2 border-t border-amber-300/60">
                            <form method="POST" action="{{ route('invitations.accept', $invitation) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition cursor-pointer">
                                    Accept & Join
                                </button>
                            </form>
                            <form method="POST" action="{{ route('invitations.decline', $invitation) }}" data-confirm="Decline this project invitation?">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl bg-surface border border-line text-sm font-medium text-ink hover:bg-paper transition cursor-pointer">
                                    Decline
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="space-y-3">
        <h2 class="text-base font-semibold text-ink">Invitation History</h2>
        <div class="bg-surface border border-line rounded-2xl overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-paper/70 border-b border-line text-xs uppercase tracking-wider text-muted">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Project</th>
                        <th class="px-4 py-3 font-semibold">Invited By</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Responded</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($historyInvitations as $invitation)
                        <tr>
                            <td class="px-4 py-3 font-medium text-ink">
                                @if($invitation->status->value === 'accepted')
                                    <a href="{{ route('projects.show', $invitation->project_id) }}" class="hover:text-accent underline decoration-line">{{ $invitation->project->name }}</a>
                                @else
                                    {{ $invitation->project->name }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $invitation->inviter->name }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$invitation->status" /></td>
                            <td class="px-4 py-3 text-muted">{{ $invitation->responded_at?->format('d M Y, H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-xs text-muted">No past invitations yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
