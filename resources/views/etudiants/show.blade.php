<x-app-layout>
    @php
        $annee = (object) ['id' => 1, 'libelle' => '2025-2026'];
        $filiere = (object) ['id' => 1, 'code' => 'EGP'];
        $niveau = (object) ['id' => 1, 'code' => 'L1'];
        $etudiant = $etudiant ?? (object) [
            'id' => 1,
            'matricule' => 'MAT-2025-001',
            'nom' => 'Dossou',
            'prenoms' => 'Aminata',
        ];
        $resultats = $resultats ?? collect([
            (object) [
                'decision' => 'admis',
                'moyenne' => 14.25,
                'pv' => (object) [
                    'id' => 1,
                    'reference' => 'PV-2025-001',
                    'annee' => $annee,
                    'filiere' => $filiere,
                    'niveau' => $niveau,
                ],
            ],
        ]);
    @endphp

    <x-slot name="header">{{ $etudiant->nom }} {{ $etudiant->prenoms }}</x-slot>

    @php
        $cle = fn($r) => $r->pv->filiere->id . '-' . $r->pv->niveau->id;
        $repetes = $resultats->groupBy($cle)->filter(fn($g) => $g->pluck('pv.annee.id')->unique()->count() > 1)->keys();
        $total = $resultats->count();
        $admis = $resultats->where('decision', 'admis')->count();
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Matricule" :value="$etudiant->matricule" />
        <x-stat-card label="PV où il apparaît" :value="$total" />
        <x-stat-card label="Décisions « admis »" :value="$admis" :hint="'sur ' . $total" />
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Année</th>
                    <th class="px-4 py-3">Filière</th>
                    <th class="px-4 py-3">Niveau</th>
                    <th class="px-4 py-3 text-right">Moyenne</th>
                    <th class="px-4 py-3">Décision</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($resultats as $r)
                    <tr>
                        <td class="px-4 py-3">{{ $r->pv->annee->libelle }}</td>
                        <td class="px-4 py-3">{{ $r->pv->filiere->code }}</td>
                        <td class="px-4 py-3">
                            {{ $r->pv->niveau->code }}
                            @if ($repetes->contains($cle($r)))
                                <span
                                    class="ml-1 rounded bg-orange-100 px-1.5 py-0.5 text-xs text-orange-800">Redoublement</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            {{ $r->moyenne !== null ? number_format($r->moyenne, 2, ',', ' ') : '—' }}</td>
                        <td class="px-4 py-3"><x-badge-decision :decision="$r->decision" /></td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('pvs.show', $r->pv->id) }}"
                                class="text-indigo-600 hover:underline">PV {{ $r->pv->reference }}</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">Cet étudiant n'apparaît dans aucun PV.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6"><x-btn variant="secondary" :href="route('etudiants.index')">Retour à la liste</x-btn></div>
</x-app-layout>