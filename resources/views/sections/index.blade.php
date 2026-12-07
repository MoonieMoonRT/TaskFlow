@extends('layouts.app')

@section('title', 'Work Sections — '.$project->name)
@section('header', 'Work Sections')

@section('content')
<x-project-nav :project="$project" :is-owner="$isOwner" />

<div class="grid lg:grid-cols-12 gap-6">
    @if($isOwner && ! $project->isArchived())
        <div class="lg:col-span-4">
            <section class="bg-note-yellow/65 border border-amber-300 rounded-2xl p-5 sticky-note-card space-y-4">
                <div>
                    <h3 class="text-base font-semibold text-ink">Create Work Section</h3>
                    <p class="text-xs text-ink/80 mt-0.5">Group tasks by discipline or milestone and assign project members.</p>
                </div>

                <form method="POST" action="{{ route('projects.sections.store', $project) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="sec-name" class="block text-xs font-semibold text-ink mb-1">Section name <span class="text-rose-600">*</span></label>
                        <input id="sec-name" name="name" type="text" value="{{ old('name') }}" required maxlength="120"
                               placeholder="e.g., UI/UX Design, Backend API"
                               class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-surface text-sm">
                    </div>
                    <div>
                        <label for="sec-desc" class="block text-xs font-semibold text-ink mb-1">Description</label>
                        <textarea id="sec-desc" name="description" rows="3"
                                  class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-surface text-sm">{{ old('description') }}</textarea>
                    </div>
                    <div>
                        <label for="sec-deadline" class="block text-xs font-semibold text-ink mb-1">Section deadline</label>
                        <input id="sec-deadline" name="deadline" type="date" value="{{ old('deadline') }}"
                               class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-surface text-sm">
                    </div>
                    <button type="submit" class="w-full px-4 py-2 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition cursor-pointer">
                        Create Section
                    </button>
                </form>
            </section>
        </div>
    @endif

    <div class="{{ $isOwner && ! $project->isArchived() ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-4">
        @if($sections->isEmpty())
            <div class="bg-surface border border-line rounded-2xl p-10 text-center">
                <p class="text-sm font-semibold text-ink">No work sections yet</p>
                <p class="text-xs text-muted mt-1">
                    {{ $isOwner ? 'Create your first Work Section using the form on the left.' : 'Ask the Project Owner to create Work Sections and assign you.' }}
                </p>
            </div>
        @else
            <div class="grid sm:grid-cols-2 gap-4">
                @foreach($sections as $item)
                    @php
                        $section = $item['section'];
                        $m = $item['metrics'];
                    @endphp
                    <div class="bg-surface border border-line rounded-2xl p-5 sticky-note-card flex flex-col justify-between gap-4">
                        <div class="space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-lg font-bold text-ink">
                                    <a href="{{ route('projects.sections.show', [$project, $section]) }}" class="hover:text-accent">
                                        {{ $section->name }}
                                    </a>
                                </h3>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-note-yellow border border-amber-300 text-ink">
                                    {{ $m['percentage'] !== null ? $m['percentage'].'%' : '—' }}
                                </span>
                            </div>

                            @if($section->description)
                                <p class="text-xs text-muted line-clamp-2">{{ $section->description }}</p>
                            @endif

                            <div class="h-2 rounded-full bg-paper border border-line overflow-hidden">
                                <div class="h-full bg-accent rounded-full" style="width: {{ $m['percentage'] ?? 0 }}%"></div>
                            </div>

                            <div class="flex flex-wrap gap-3 text-xs text-muted pt-1">
                                <span>{{ $m['total'] }} tasks</span>
                                <span>{{ $m['done'] }} done</span>
                                @if($m['in_review'] > 0)
                                    <span class="text-rose-700 font-medium">{{ $m['in_review'] }} in review</span>
                                @endif
                                <span>{{ $section->members->count() }} members</span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-line flex items-center justify-between text-xs">
                            <span class="text-muted">{{ $section->deadline ? 'Due '.$section->deadline->format('d M Y') : 'No deadline' }}</span>
                            <a href="{{ route('projects.sections.show', [$project, $section]) }}" class="font-semibold text-accent hover:underline">
                                Open Section →
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
