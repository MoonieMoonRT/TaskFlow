@extends('layouts.app')

@section('title', 'Project Settings — '.$project->name)
@section('header', 'Project Settings')

@section('content')
<x-project-nav :project="$project" :is-owner="true" />

<div class="grid lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8 bg-surface border border-line rounded-2xl p-6">
        <h3 class="text-base font-semibold text-ink mb-4">General Information</h3>
        <form method="POST" action="{{ route('projects.update', $project) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit-name" class="block text-sm font-medium text-ink mb-1">Project name <span class="text-rose-600">*</span></label>
                <input id="edit-name" name="name" type="text" value="{{ old('name', $project->name) }}" required
                       class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
            </div>

            <div>
                <label for="edit-description" class="block text-sm font-medium text-ink mb-1">Description</label>
                <textarea id="edit-description" name="description" rows="4"
                          class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">{{ old('description', $project->description) }}</textarea>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label for="edit-start" class="block text-sm font-medium text-ink mb-1">Start date</label>
                    <input id="edit-start" name="start_date" type="date" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}"
                           class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
                </div>
                <div>
                    <label for="edit-deadline" class="block text-sm font-medium text-ink mb-1">Deadline</label>
                    <input id="edit-deadline" name="deadline" type="date" value="{{ old('deadline', $project->deadline?->format('Y-m-d')) }}"
                           class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
                </div>
                <div>
                    <label for="edit-status" class="block text-sm font-medium text-ink mb-1">Status</label>
                    <select id="edit-status" name="status" class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}" @selected(old('status', $project->status->value) === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="px-5 py-2 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-4 space-y-6">
        <section class="bg-note-pink/55 border border-rose-300 rounded-2xl p-6 space-y-3">
            <h3 class="text-base font-semibold text-rose-950">Archive Project</h3>
            @if($project->isArchived())
                <p class="text-sm text-rose-900">
                    This project was archived on {{ $project->archived_at?->format('d M Y, H:i') }}.
                    Records and submission history remain preserved in read-only mode.
                </p>
            @else
                <p class="text-xs text-rose-900 leading-relaxed">
                    Archiving sets the project to read-only while preserving all Work Sections, Tasks, Submission history, and Activity logs.
                </p>
                <form method="POST" action="{{ route('projects.archive', $project) }}"
                      data-confirm="Archive this project? Members will be notified and tasks will become read-only.">
                    @csrf
                    <button type="submit" class="w-full px-4 py-2 rounded-xl bg-rose-700 text-white text-sm font-semibold hover:bg-rose-800 transition cursor-pointer">
                        Archive Project
                    </button>
                </form>
            @endif
        </section>
    </div>
</div>
@endsection
