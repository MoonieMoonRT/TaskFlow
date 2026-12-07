@props(['priority'])

@php
    $symbol = match ($priority->value) {
        'high' => '▲',
        'medium' => '■',
        'low' => '▼',
        default => '•',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border '.$priority->badgeClasses()]) }}>
    <span aria-hidden="true" class="text-[10px]">{{ $symbol }}</span>
    <span>{{ $priority->label() }}</span>
</span>
