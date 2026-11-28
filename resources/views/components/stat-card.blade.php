@props(['label', 'value', 'badge' => null, 'tone' => 'green', 'hint' => null])
@php
    $tones = [
        'green' => 'bg-brand-50 text-brand-700',
        'red' => 'bg-danger/10 text-danger',
        'blue' => 'bg-info/10 text-info',
        'yellow' => 'bg-accent/30 text-slate-800',
        'gray' => 'bg-slate-100 text-slate-600',
    ];
@endphp
<div class="rounded-xl border border-line bg-white p-5">
    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
    <div class="mt-3 flex items-center justify-between gap-2">
        <p class="text-3xl font-semibold tracking-tight text-slate-900">{{ $value }}</p>
        @if ($badge)
            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $tones[$tone] ?? $tones['green'] }}">{{ $badge }}</span>
        @endif
    </div>
    @if ($hint)
        <p class="mt-3 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
