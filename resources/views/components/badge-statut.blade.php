@props(['statut'])
@php
    $map = [
        'brouillon' => ['Brouillon', 'bg-accent/30 text-slate-800'],
        'valide' => ['Validé', 'bg-brand-50 text-brand-700'],
        'archive' => ['Archivé', 'bg-slate-100 text-slate-600'],
    ];
    [$label, $c] = $map[$statut] ?? [$statut, 'bg-slate-100 text-slate-600'];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium $c"]) }}>{{ $label }}</span>
