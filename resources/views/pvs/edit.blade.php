<x-app-layout>
    @php
        $pv = $pv ?? (object) [
            'id' => 1,
            'reference' => 'PV-2025-001',
            'promotion_id' => 1,
            'date_deliberation' => now(),
            'president_jury' => 'Aminata Exemple',
            'membres' => collect([]),
        ];
    @endphp

    <x-slot name="header">Modifier le PV {{ $pv->reference }}</x-slot>
    <div class="max-w-3xl">
        @include('pvs._form', ['action' => route('pvs.update', $pv->id), 'pv' => $pv])
    </div>
</x-app-layout>