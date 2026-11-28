@props(['decision'])
@php
    $map = [
        'admis' => ['Admis', 'bg-brand-50 text-brand-700'],
        'ajourne' => ['Ajourné', 'bg-danger/10 text-danger'],
        'rattrapage' => ['Rattrapage', 'bg-accent/30 text-slate-800'],
    ];
    [$label, $c] = $map[$decision] ?? [$decision ?? '—', 'bg-slate-100 text-slate-600'];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium $c"]) }}>{{ $label }}</span>
