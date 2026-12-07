@if (session('status'))
    <div role="status" class="mb-5 rounded-xl border border-emerald-300 bg-note-sage/75 px-4 py-3 text-sm font-medium text-ink flex items-center gap-2.5">
        <svg class="w-5 h-5 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        <span>{{ session('status') }}</span>
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-5 rounded-xl border border-rose-300 bg-note-pink/80 px-4 py-3 text-sm text-ink">
        <div class="font-semibold text-rose-900 mb-1">Please review the following issues:</div>
        <ul class="list-disc list-inside space-y-0.5 text-rose-900">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
