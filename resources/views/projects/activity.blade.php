@extends('layouts.app')

@section('title', 'Activity — '.$project->name)
@section('header', 'Project Activity Log')

@section('content')
<x-project-nav :project="$project" :is-owner="$isOwner" />

<div class="space-y-5">
    <form method="GET" action="{{ route('projects.activity', $project) }}" class="bg-surface border border-line rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label for="act-action" class="sr-only">Action</label>
            <select id="act-action" name="action" class="w-full px-3 py-2 rounded-xl border border-line bg-paper/50 text-sm">
                <option value="">All Actions</option>
                @foreach($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ str_replace('_', ' ', ucfirst($action)) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="act-user" class="sr-only">Member</label>
            <select id="act-user" name="user_id" class="w-full px-3 py-2 rounded-xl border border-line bg-paper/50 text-sm">
                <option value="">All Users</option>
                @foreach($project->members as $member)
                    <option value="{{ $member->id }}" @selected(request('user_id') == $member->id)>{{ $member->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-ink text-white text-sm font-semibold hover:opacity-90 cursor-pointer">Filter</button>
            @if(request()->hasAny(['action', 'user_id']))
                <a href="{{ route('projects.activity', $project) }}" class="px-3 py-2 rounded-xl border border-line text-sm text-muted hover:text-ink">Reset</a>
            @endif
        </div>
    </form>

    <div class="bg-surface border border-line rounded-2xl divide-y divide-line">
        @forelse($activities as $act)
            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="space-y-0.5">
                    <p class="text-sm text-ink">{{ $act->description }}</p>
                    <p class="text-xs text-muted">
                        By <span class="font-medium text-ink">{{ $act->user->name }}</span>
                        • <span class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-paper border border-line">{{ $act->action }}</span>
                        @if($act->task)
                            • <a href="{{ route('tasks.show', $act->task) }}" class="text-accent hover:underline">View Task</a>
                        @endif
                    </p>
                </div>
                <span class="text-xs text-muted shrink-0">{{ $act->created_at->format('d M Y, H:i') }}</span>
            </div>
        @empty
            <div class="p-10 text-center text-sm text-muted">No activities recorded matching these filters.</div>
        @endforelse
    </div>

    {{ $activities->links() }}
</div>
@endsection
