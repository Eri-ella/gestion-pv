<x-app-layout :title="$etudiant->nom">
    @php
        $resultats = $etudiant->resultats
            ->sortBy(fn ($r) => $r->pv->promotion->annee->libelle)->values();
        // Même filière + niveau sur plusieurs années = redoublement
        $cle = fn ($r) => $r->pv->promotion->filiere_id . '-' . $r->pv->promotion->niveau_id;
        $redoublements = $resultats->groupBy($cle)
            ->filter(fn ($g) => $g->map(fn ($r) => $r->pv->promotion->annee_universitaire_id)->unique()->count() > 1)
            ->keys();
        $total = $resultats->count();
        $admis = $resultats->where('decision', 'admis')->count();
    @endphp

    <x-page-header :title="$etudiant->nom . ' ' . $etudiant->prenoms" :subtitle="'Matricule ' . $etudiant->matricule">
        <x-slot:actions>
            <x-btn variant="secondary" :href="route('etudiants.index')">Retour à la liste</x-btn>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Promotion d'origine" :value="$etudiant->promotion->libelle" />
        <x-stat-card label="PV où il apparaît" :value="$total" />
        <x-stat-card label="Décisions « admis »" :value="$admis" :hint="'sur ' . $total" />
    </div>

    <x-card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Année</th>
                        <th class="px-5 py-3 font-medium">Filière</th>
                        <th class="px-5 py-3 font-medium">Niveau</th>
                        <th class="px-5 py-3 text-right font-medium">Moyenne</th>
                        <th class="px-5 py-3 font-medium">Décision</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($resultats as $r)
                        @php $p = $r->pv->promotion; @endphp
                        <tr>
                            <td class="px-5 py-3">{{ $p->annee->libelle }}</td>
                            <td class="px-5 py-3">{{ $p->filiere->code }}</td>
                            <td class="px-5 py-3">
                                {{ $p->niveau->libelle }}
                                @if ($redoublements->contains($cle($r)))
                                    <span class="ml-1 rounded-full bg-accent/30 px-2 py-0.5 text-xs font-medium text-slate-800">Redoublement</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">{{ $r->moyenne !== null ? number_format((float) $r->moyenne, 2, ',', ' ') : '—' }}</td>
                            <td class="px-5 py-3"><x-badge-decision :decision="$r->decision" /></td>
                            <td class="px-5 py-3 text-right"><a href="{{ route('pvs.show', $r->pv) }}" class="font-medium text-brand-600 hover:underline">PV {{ $r->pv->reference }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Cet étudiant n'apparaît dans aucun PV.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</x-app-layout>
