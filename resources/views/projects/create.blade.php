@extends('layouts.app')

@section('title', 'Create Project')
@section('header', 'Create New Project')

@section('content')
<div class="max-w-2xl mx-auto bg-surface border border-line rounded-2xl p-6 sm:p-8 sticky-note-card">
    <div class="mb-6">
        <h2 class="text-xl font-bold text-ink">New Project Workspace</h2>
        <p class="mt-1 text-sm text-muted">You will automatically become the Owner of this project.</p>
    </div>

    <form method="POST" action="{{ route('projects.store') }}" class="space-y-5">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-ink mb-1">Project name <span class="text-rose-600">*</span></label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="150"
                   placeholder="e.g., Website Revamp Q4"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-ink mb-1">Description</label>
            <textarea id="description" name="description" rows="4"
                      placeholder="Brief overview of goals and deliverables..."
                      class="w-full px-3.5 py-2.5 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">{{ old('description') }}</textarea>
        </div>

        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label for="start_date" class="block text-sm font-medium text-ink mb-1">Start date</label>
                <input id="start_date" name="start_date" type="date" value="{{ old('start_date') }}"
                       class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
            </div>
            <div>
                <label for="deadline" class="block text-sm font-medium text-ink mb-1">Deadline</label>
                <input id="deadline" name="deadline" type="date" value="{{ old('deadline') }}"
                       class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
            </div>
            <div>
                <label for="status" class="block text-sm font-medium text-ink mb-1">Initial status</label>
                <select id="status" name="status" class="w-full px-3.5 py-2 rounded-xl border border-line bg-paper/40 text-sm focus:bg-surface">
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" @selected(old('status', 'active') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="pt-3 flex items-center justify-end gap-3 border-t border-line">
            <a href="{{ route('projects.index') }}" class="px-4 py-2 rounded-xl border border-line text-sm font-medium text-ink hover:bg-paper">Cancel</a>
            <button type="submit" class="px-5 py-2 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition cursor-pointer">
                Create Project
            </button>
        </div>
    </form>
</div>
@endsection
