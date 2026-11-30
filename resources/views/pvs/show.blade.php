<x-app-layout :title="$pv->reference">
    @php
        $u = auth()->user();
        $peutEditer = $u->isRole('administrateur') || ($u->isRole('agent_scolarite') && $pv->statut === 'brouillon');
        $peutValider = $u->isRole('administrateur', 'chef_departement');
        $ext = $pv->fichier_path ? strtolower(pathinfo($pv->fichier_path, PATHINFO_EXTENSION)) : null;
        $resultats = $pv->resultats->sortBy(fn ($r) => $r->etudiant->nom . ' ' . $r->etudiant->prenoms)->values();
        $decisions = $resultats->whereNotNull('decision');
        $taux = $decisions->count() ? round($decisions->where('decision', 'admis')->count() / $decisions->count() * 100, 1) : null;
    @endphp

    <x-page-header :title="$pv->reference" :subtitle="$pv->promotion->libelle">
        <x-slot:actions>
            <x-badge-statut :statut="$pv->statut" class="mr-1" />
            <x-btn variant="secondary" :href="route('pvs.resultats.export', [$pv, 'xlsx'])">Excel</x-btn>
            <x-btn variant="secondary" :href="route('pvs.resultats.export', [$pv, 'pdf'])">PDF</x-btn>
            @if ($ocrDisponible && $peutEditer)
                <form method="POST" action="{{ route('pvs.ocr', $pv) }}">
                    @csrf
                    <x-btn variant="secondary">Lire le scan (OCR)</x-btn>
                </form>
            @endif
            @if ($peutEditer)
                <x-btn variant="secondary" :href="route('pvs.edit', $pv)">Modifier</x-btn>
                <x-btn variant="secondary" :href="route('pvs.import', ['promotion_id' => $pv->promotion_id])"><x-icon name="upload" class="h-4 w-4" /> Importer</x-btn>
            @endif
            @if ($peutValider && $pv->statut === 'brouillon')
                <form method="POST" action="{{ route('pvs.valider', $pv) }}" onsubmit="return confirm('Valider ce PV ? Il ne sera plus modifiable.')">
                    @csrf <x-btn>Valider</x-btn>
                </form>
            @endif
            @if ($peutValider && $pv->statut === 'valide')
                <form method="POST" action="{{ route('pvs.archiver', $pv) }}" onsubmit="return confirm('Archiver ce PV ?')">
                    @csrf <x-btn variant="secondary">Archiver</x-btn>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if (session('import_errors') && count(session('import_errors')))
        <div class="mb-4 rounded-lg border border-accent bg-accent/20 px-4 py-3 text-sm text-slate-800">
            <p class="font-medium">{{ count(session('import_errors')) }} ligne(s) ignorée(s) à l'import :</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach (session('import_errors') as $err)
                    <li>Ligne {{ $err['ligne'] }} : {{ $err['message'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Résultats" :value="$resultats->count()" />
        <x-stat-card label="Taux de réussite" :value="$taux !== null ? number_format($taux, 1, ',', ' ') . ' %' : '—'"
            :hint="$decisions->where('decision', 'admis')->count() . ' admis sur ' . $decisions->count()" />
        <x-stat-card label="Date de délibération" :value="$pv->date_deliberation?->format('d/m/Y') ?? '—'" />
        <x-stat-card label="Président du jury" :value="$pv->president_jury ?: '—'" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Résultats --}}
            <x-card class="overflow-hidden" x-data="{ filtre: '' }">
                <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                    <h2 class="font-semibold text-slate-900">Résultats des étudiants</h2>
                    <x-text-input x-model="filtre" placeholder="Filtrer (nom, matricule)…" class="w-56" />
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-6 py-2.5 font-medium">Matricule</th>
                                <th class="px-6 py-2.5 font-medium">Nom et prénoms</th>
                                <th class="px-6 py-2.5 text-right font-medium">Moyenne</th>
                                <th class="px-6 py-2.5 text-right font-medium">Crédits</th>
                                <th class="px-6 py-2.5 font-medium">Décision</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($resultats as $r)
                                <tr x-show="!filtre || @js(mb_strtolower($r->etudiant->matricule . ' ' . $r->etudiant->nom . ' ' . $r->etudiant->prenoms)).includes(filtre.toLowerCase())">
                                    <td class="px-6 py-2.5 font-mono text-xs">{{ $r->etudiant->matricule }}</td>
                                    <td class="px-6 py-2.5"><a href="{{ route('etudiants.show', $r->etudiant) }}" class="hover:text-brand-600">{{ $r->etudiant->nom }} {{ $r->etudiant->prenoms }}</a></td>
                                    <td class="px-6 py-2.5 text-right">{{ $r->moyenne !== null ? number_format((float) $r->moyenne, 2, ',', ' ') : '—' }}</td>
                                    <td class="px-6 py-2.5 text-right">{{ (float) $r->credits_valides }}</td>
                                    <td class="px-6 py-2.5"><x-badge-decision :decision="$r->decision" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">Aucun résultat pour ce PV.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{-- Saisie manuelle --}}
            @if ($peutEditer)
                <x-card class="p-6">
                    <h2 class="font-semibold text-slate-900">Ajouter / corriger un résultat</h2>
                    <p class="text-sm text-slate-500">Nom et prénoms ne servent que pour un nouvel étudiant.</p>
                    <form method="POST" action="{{ route('pvs.resultat.add', $pv) }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @csrf
                        <x-text-input name="matricule" placeholder="Matricule" required class="w-full" :value="old('matricule')" />
                        <x-text-input name="nom" placeholder="Nom" class="w-full" :value="old('nom')" />
                        <x-text-input name="prenoms" placeholder="Prénoms" class="w-full" :value="old('prenoms')" />
                        <x-text-input name="moyenne" type="number" step="0.01" min="0" max="20" placeholder="Moyenne /20" class="w-full" :value="old('moyenne')" />
                        <x-text-input name="credits_valides" type="number" step="0.5" min="0" placeholder="Crédits validés" class="w-full" :value="old('credits_valides')" />
                        <x-select name="decision" class="w-full">
                            <option value="">Décision…</option>
                            <option value="admis">Admis</option>
                            <option value="ajourne">Ajourné</option>
                            <option value="rattrapage">Rattrapage</option>
                        </x-select>
                        <div class="sm:col-span-2 lg:col-span-3"><x-btn>Enregistrer</x-btn></div>
                    </form>
                </x-card>
            @endif
        </div>

        <div class="space-y-6">
            {{-- Jury --}}
            <x-card class="p-6">
                <h2 class="font-semibold text-slate-900">Jury</h2>
                <ul class="mt-3 divide-y divide-line text-sm">
                    @forelse ($pv->membres as $m)
                        <li class="flex items-center justify-between gap-2 py-2">
                            <span>{{ $m->nom }}<span class="block text-xs text-slate-500">{{ $m->fonction ?: '—' }}</span></span>
                            @if ($m->president)
                                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700">Président</span>
                            @endif
                        </li>
                    @empty
                        <li class="py-4 text-center text-slate-500">Aucun membre renseigné.</li>
                    @endforelse
                </ul>
            </x-card>

            {{-- Scan --}}
            <x-card class="p-6">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-slate-900">Scan du PV</h2>
                    @if ($ext)
                        <a href="{{ route('pvs.fichier', $pv) }}" target="_blank" class="text-sm font-medium text-brand-600 hover:underline">Ouvrir</a>
                    @endif
                </div>
                @if ($ext === 'pdf')
                    <iframe src="{{ route('pvs.fichier', $pv) }}" class="mt-3 h-96 w-full rounded-lg border border-line"></iframe>
                @elseif ($ext)
                    <img src="{{ route('pvs.fichier', $pv) }}" alt="Scan du PV" class="mt-3 w-full rounded-lg border border-line">
                @else
                    <p class="mt-6 pb-4 text-center text-sm text-slate-500">Aucun scan téléversé.</p>
                @endif
            </x-card>

            @if ($pv->statut !== 'brouillon' && $pv->validateur)
                <p class="px-1 text-xs text-slate-500">Validé par {{ $pv->validateur->name }} le {{ $pv->date_validation?->format('d/m/Y à H:i') }}.</p>
            @endif
        </div>
    </div>
</x-app-layout>
