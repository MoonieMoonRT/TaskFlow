@props(['status'])

@php
    $icon = match ($status->value) {
        'to_do', 'planning', 'pending' => '○',
        'in_progress', 'active' => '◐',
        'in_review' => '◉',
        'done', 'completed', 'approved' => '✓',
        'revision_requested', 'declined' => '↺',
        default => '•',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium border '.$status->badgeClasses()]) }}>
    <span aria-hidden="true">{{ $icon }}</span>
    <span>{{ $status->label() }}</span>
</span>
