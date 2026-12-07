@extends('layouts.app')

@section('title', 'Members — '.$project->name)
@section('header', 'Member Management')

@section('content')
<x-project-nav :project="$project" :is-owner="$isOwner" />

<div class="grid lg:grid-cols-12 gap-6">
    @if($isOwner && ! $project->isArchived())
        <div class="lg:col-span-4 space-y-6">
            <section class="bg-note-yellow/65 border border-amber-300 rounded-2xl p-5 sticky-note-card space-y-4">
                <div>
                    <h3 class="text-base font-semibold text-ink">Invite by Public User ID</h3>
                    <p class="text-xs text-ink/80 mt-0.5">Ask your teammate for their Public User ID from their Profile page (e.g. TF-XXXXXX).</p>
                </div>

                <form method="POST" action="{{ route('projects.invitations.store', $project) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="invite-public-id" class="block text-xs font-semibold text-ink mb-1">Public User ID</label>
                        <input id="invite-public-id" name="public_id" type="text" value="{{ old('public_id') }}" required
                               placeholder="TF-AB12CD"
                               class="w-full px-3.5 py-2 rounded-xl border border-amber-300 bg-surface font-mono text-sm uppercase">
                    </div>
                    <button type="submit" class="w-full px-4 py-2 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition cursor-pointer">
                        Send Invitation
                    </button>
                </form>
            </section>
        </div>
    @endif

    <div class="{{ $isOwner && ! $project->isArchived() ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-6">
        {{-- Active Members --}}
        <section class="bg-surface border border-line rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-line flex items-center justify-between">
                <h3 class="text-base font-semibold text-ink">Project Members ({{ $project->members->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-paper/70 border-b border-line text-xs uppercase tracking-wider text-muted">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Member</th>
                            <th class="px-4 py-3 font-semibold">Public ID</th>
                            <th class="px-4 py-3 font-semibold">Role</th>
                            <th class="px-4 py-3 font-semibold">Joined</th>
                            @if($isOwner)
                                <th class="px-4 py-3 font-semibold text-right">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($project->members as $member)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-ink">{{ $member->name }}</div>
                                    <div class="text-xs text-muted">{{ $member->email }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-ink">{{ $member->public_id }}</td>
                                <td class="px-4 py-3">
                                    @if($project->isOwner($member))
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-note-yellow border border-amber-300 text-ink">Owner</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-paper border border-line text-muted">Member</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-muted">
                                    {{ $member->pivot?->joined_at ? \Illuminate\Support\Carbon::parse($member->pivot->joined_at)->format('d M Y') : '—' }}
                                </td>
                                @if($isOwner)
                                    <td class="px-4 py-3 text-right">
                                        @if(! $project->isOwner($member) && ! $project->isArchived())
                                            <form method="POST" action="{{ route('projects.members.destroy', [$project, $member]) }}"
                                                  data-confirm="Remove {{ $member->name }} from this project? Historical tasks and submissions will be kept.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1 rounded-lg border border-rose-300 text-xs font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                                                    Remove
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-muted">—</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Sent Invitations (Owner Only) --}}
        @if($isOwner)
            <section class="bg-surface border border-line rounded-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-line">
                    <h3 class="text-base font-semibold text-ink">Sent Invitations</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-paper/70 border-b border-line text-xs uppercase tracking-wider text-muted">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Invitee</th>
                                <th class="px-4 py-3 font-semibold">Public ID</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold">Sent</th>
                                <th class="px-4 py-3 font-semibold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse($invitations as $invitation)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $invitation->invitee->name }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-muted">{{ $invitation->invitee->public_id }}</td>
                                    <td class="px-4 py-3"><x-status-badge :status="$invitation->status" /></td>
                                    <td class="px-4 py-3 text-xs text-muted">{{ $invitation->created_at->diffForHumans() }}</td>
                                    <td class="px-4 py-3 text-right">
                                        @if($invitation->status->value === 'pending')
                                            <form method="POST" action="{{ route('invitations.cancel', $invitation) }}" data-confirm="Cancel this pending invitation?">
                                                @csrf
                                                <button type="submit" class="px-3 py-1 rounded-lg border border-line text-xs font-medium text-ink hover:bg-paper cursor-pointer">
                                                    Cancel
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-xs text-muted">No invitations sent yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
