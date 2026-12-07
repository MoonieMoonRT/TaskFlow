@extends('layouts.app')

@section('title', 'My Projects')
@section('header', 'My Projects')

@section('content')
<div class="space-y-6">
    <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <form method="GET" action="{{ route('projects.index') }}" class="flex-1 grid grid-cols-1 sm:grid-cols-4 gap-2.5">
            <div>
                <label for="proj-q" class="sr-only">Search projects</label>
                <input id="proj-q" name="q" type="search" value="{{ request('q') }}" placeholder="Search projects..."
                       class="w-full px-3 py-2 rounded-xl border border-line bg-paper/50 text-sm">
            </div>
            <div>
                <label for="proj-status" class="sr-only">Status</label>
                <select id="proj-status" name="status" class="w-full px-3 py-2 rounded-xl border border-line bg-paper/50 text-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="proj-role" class="sr-only">Role</label>
                <select id="proj-role" name="role" class="w-full px-3 py-2 rounded-xl border border-line bg-paper/50 text-sm">
                    <option value="">All Roles</option>
                    <option value="owner" @selected(request('role') === 'owner')>Owned by Me</option>
                    <option value="member" @selected(request('role') === 'member')>Joined as Member</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-ink text-white text-sm font-semibold hover:opacity-90 cursor-pointer">Filter</button>
                @if(request()->hasAny(['q', 'status', 'role']))
                    <a href="{{ route('projects.index') }}" class="px-3 py-2 rounded-xl border border-line text-sm text-muted hover:text-ink">Reset</a>
                @endif
            </div>
        </form>

        <a href="{{ route('projects.create') }}" class="px-4 py-2.5 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition text-center shrink-0">
            + Create Project
        </a>
    </div>

    @if($projects->isEmpty())
        <div class="bg-surface border border-line rounded-2xl p-12 text-center space-y-3">
            <h2 class="text-lg font-bold text-ink">No projects yet</h2>
            <p class="text-sm text-muted max-w-md mx-auto">Create your first project to organize work sections, invite team members, and track deliverables.</p>
            <div class="pt-2">
                <a href="{{ route('projects.create') }}" class="inline-block px-5 py-2.5 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover">
                    Create Your First Project
                </a>
            </div>
        </div>
    @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($projects as $item)
                @php $project = $item['project']; @endphp
                <div class="bg-surface border border-line rounded-2xl p-5 sticky-note-card flex flex-col justify-between gap-4 hover:border-accent/60 transition">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <x-status-badge :status="$project->status" />
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $item['is_owner'] ? 'bg-note-yellow border-amber-300 text-ink' : 'bg-paper border-line text-muted' }}">
                                {{ $item['is_owner'] ? 'Owner' : 'Member' }}
                            </span>
                        </div>

                        <div>
                            <h3 class="text-lg font-bold text-ink">
                                <a href="{{ route('projects.show', $project) }}" class="hover:text-accent transition">{{ $project->name }}</a>
                            </h3>
                            @if($project->description)
                                <p class="mt-1 text-xs text-muted line-clamp-2">{{ $project->description }}</p>
                            @endif
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-muted font-medium">Project Progress</span>
                                <span class="font-bold text-ink">{{ $item['progress'] }}%</span>
                            </div>
                            <div class="h-2 rounded-full bg-paper border border-line overflow-hidden">
                                <div class="h-full bg-accent rounded-full" style="width: {{ $item['progress'] }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-line flex items-center justify-between text-xs text-muted">
                        <div class="flex items-center gap-3">
                            <span>{{ $item['sections_count'] }} sections</span>
                            <span>{{ $item['tasks_count'] }} tasks</span>
                            <span>{{ $project->members_count }} members</span>
                        </div>
                        <a href="{{ route('projects.show', $project) }}" class="font-semibold text-accent hover:underline">Open →</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
