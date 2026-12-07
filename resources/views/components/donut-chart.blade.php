@props(['segments', 'title' => 'Task Distribution', 'centerLabel' => 'Tasks'])

@php
    $total = collect($segments)->sum('count');
    $radius = 40;
    $circumference = 2 * pi() * $radius;
    $offset = 0;
@endphp

<div class="bg-surface border border-line rounded-2xl p-5">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-sm font-semibold text-ink">{{ $title }}</h3>
        <span class="text-xs font-medium text-muted">{{ $total }} total</span>
    </div>

    @if($total === 0)
        <div class="py-8 text-center">
            <p class="text-sm text-muted">No tasks yet to display in this chart.</p>
        </div>
    @else
        <div class="flex flex-col sm:flex-row items-center gap-6">
            <div class="relative w-32 h-32 shrink-0">
                <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90" role="img" aria-label="{{ $title }}: {{ $total }} {{ $centerLabel }}">
                    <circle cx="50" cy="50" r="{{ $radius }}" fill="transparent" stroke="#F0ECE1" stroke-width="14" />
                    @foreach($segments as $seg)
                        @if($seg['count'] > 0)
                            @php
                                $portion = ($seg['count'] / $total) * $circumference;
                                $dashArray = "{$portion} {$circumference}";
                                $dashOffset = -$offset;
                                $offset += $portion;
                            @endphp
                            <circle
                                cx="50"
                                cy="50"
                                r="{{ $radius }}"
                                fill="transparent"
                                stroke="{{ $seg['color'] }}"
                                stroke-width="14"
                                stroke-dasharray="{{ $dashArray }}"
                                stroke-dashoffset="{{ $dashOffset }}"
                            />
                        @endif
                    @endforeach
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                    <span class="text-xl font-bold text-ink">{{ $total }}</span>
                    <span class="text-[11px] text-muted">{{ $centerLabel }}</span>
                </div>
            </div>

            <dl class="flex-1 w-full space-y-2">
                @foreach($segments as $seg)
                    @php
                        $pct = $total > 0 ? round(($seg['count'] / $total) * 100) : 0;
                    @endphp
                    <div class="flex items-center justify-between text-xs">
                        <dt class="flex items-center gap-2 text-ink font-medium">
                            <span class="w-3 h-3 rounded-sm border border-ink/15 inline-block" style="background-color: {{ $seg['color'] }}"></span>
                            <span>{{ $seg['label'] }}</span>
                        </dt>
                        <dd class="text-muted font-medium">
                            <span class="text-ink font-semibold">{{ $seg['count'] }}</span> ({{ $pct }}%)
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif
</div>
