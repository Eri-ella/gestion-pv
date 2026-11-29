<x-app-layout title="Recherche">
    <x-page-header title="Recherche" :subtitle="$q !== '' ? 'Résultats pour « ' . $q . ' »' : 'Saisissez un PV, un matricule ou un nom d’étudiant dans la barre du haut.'" />

    @if ($q !== '')
        <div class="grid gap-6 lg:grid-cols-2">
            <x-card class="overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4">
                    <h2 class="font-semibold text-slate-900">Procès-verbaux <span class="text-sm font-normal text-slate-500">({{ $totalPvs }})</span></h2>
                    @if ($totalPvs > $pvs->count())
                        <a href="{{ route('pvs.index', ['q' => $q]) }}" class="text-sm font-medium text-brand-600 hover:underline">Tout voir</a>
                    @endif
                </div>
                <ul class="divide-y divide-line border-t border-line">
                    @forelse ($pvs as $pv)
                        <li>
                            <a href="{{ route('pvs.show', $pv) }}" class="block px-6 py-3 hover:bg-slate-50">
                                <p class="text-sm font-medium text-slate-900">{{ $pv->reference }}</p>
                                <p class="text-xs text-slate-500">{{ $pv->promotion->libelle }} · {{ $pv->periode }}</p>
                            </a>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center text-sm text-slate-500">Aucun PV trouvé.</li>
                    @endforelse
                </ul>
            </x-card>

            <x-card class="overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4">
                    <h2 class="font-semibold text-slate-900">Étudiants <span class="text-sm font-normal text-slate-500">({{ $totalEtudiants }})</span></h2>
                    @if ($totalEtudiants > $etudiants->count())
                        <a href="{{ route('etudiants.index', ['q' => $q]) }}" class="text-sm font-medium text-brand-600 hover:underline">Tout voir</a>
                    @endif
                </div>
                <ul class="divide-y divide-line border-t border-line">
                    @forelse ($etudiants as $e)
                        <li>
                            <a href="{{ route('etudiants.show', $e) }}" class="block px-6 py-3 hover:bg-slate-50">
                                <p class="text-sm font-medium text-slate-900">{{ $e->nom }} {{ $e->prenoms }}</p>
                                <p class="text-xs text-slate-500">{{ $e->matricule }} · {{ $e->promotion?->libelle }}</p>
                            </a>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center text-sm text-slate-500">Aucun étudiant trouvé.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>
    @endif
</x-app-layout>
