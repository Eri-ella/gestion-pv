<x-app-layout title="Procès-verbaux">
    <x-page-header title="Procès-verbaux" subtitle="Recherche multicritère : référence, étudiant, matricule, filière, année, niveau, semestre, session, décision.">
        <x-slot:actions>
            @if (auth()->user()->isRole('administrateur', 'agent_scolarite'))
                <x-btn variant="secondary" :href="route('pvs.import')"><x-icon name="upload" class="h-4 w-4" /> Importer</x-btn>
                <x-btn :href="route('pvs.create')"><x-icon name="plus" class="h-4 w-4" /> Nouveau PV</x-btn>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card class="p-4">
        <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-text-input name="q" :value="request('q')" placeholder="Référence, nom, matricule…" class="w-full sm:col-span-2 lg:col-span-4" />
            <x-select name="annee_id" class="w-full">
                <option value="">Toutes les années</option>
                @foreach ($annees as $a)
                    <option value="{{ $a->id }}" @selected(request('annee_id') == $a->id)>{{ $a->libelle }}</option>
                @endforeach
            </x-select>
            <x-select name="filiere_id" class="w-full">
                <option value="">Toutes les filières</option>
                @foreach ($filieres as $f)
                    <option value="{{ $f->id }}" @selected(request('filiere_id') == $f->id)>{{ $f->code }} — {{ $f->libelle }}</option>
                @endforeach
            </x-select>
            <x-select name="niveau_id" class="w-full">
                <option value="">Tous les niveaux</option>
                @foreach ($niveaux as $n)
                    <option value="{{ $n->id }}" @selected(request('niveau_id') == $n->id)>{{ $n->libelle }}</option>
                @endforeach
            </x-select>
            <x-select name="decision" class="w-full">
                <option value="">Toutes les décisions</option>
                @foreach (['admis' => 'Admis', 'ajourne' => 'Ajourné', 'rattrapage' => 'Rattrapage'] as $k => $l)
                    <option value="{{ $k }}" @selected(request('decision') === $k)>{{ $l }}</option>
                @endforeach
            </x-select>
            <x-select name="statut" class="w-full">
                <option value="">Tous les statuts</option>
                @foreach (['brouillon' => 'Brouillon', 'valide' => 'Validé', 'archive' => 'Archivé'] as $k => $l)
                    <option value="{{ $k }}" @selected(request('statut') === $k)>{{ $l }}</option>
                @endforeach
            </x-select>
            <x-select name="semestre" class="w-full">
                <option value="">Tous les semestres</option>
                @foreach (\App\Models\Pv::SEMESTRES as $sem)
                    <option value="{{ $sem }}" @selected(request('semestre') === $sem)>{{ $sem === 'annuel' ? 'Annuel' : $sem }}</option>
                @endforeach
            </x-select>
            <x-select name="session" class="w-full">
                <option value="">Toutes les sessions</option>
                @foreach (\App\Models\Pv::SESSIONS as $ses)
                    <option value="{{ $ses }}" @selected(request('session') === $ses)>{{ ucfirst($ses) }}</option>
                @endforeach
            </x-select>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-3 lg:justify-end">
                <x-btn>Filtrer</x-btn>
                <x-btn variant="secondary" :href="route('pvs.index')">Réinitialiser</x-btn>
            </div>
        </form>
    </x-card>

    <x-card class="mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Référence</th>
                        <th class="px-5 py-3 font-medium">Promotion</th>
                        <th class="px-5 py-3 font-medium">Délibération</th>
                        <th class="px-5 py-3 text-right font-medium">Résultats</th>
                        <th class="px-5 py-3 font-medium">Scan</th>
                        <th class="px-5 py-3 font-medium">Statut</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($pvs as $pv)
                        <tr class="hover:bg-surface/60">
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $pv->reference }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $pv->promotion->libelle }} <span class="text-xs text-slate-400">· {{ $pv->periode }}</span></td>
                            <td class="px-5 py-3 text-slate-600">{{ $pv->date_deliberation?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-5 py-3 text-right">{{ $pv->resultats->count() }}</td>
                            <td class="px-5 py-3">
                                @if ($pv->fichier_path)
                                    <span class="text-brand-600">✓</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3"><x-badge-statut :statut="$pv->statut" /></td>
                            <td class="px-5 py-3 text-right"><a href="{{ route('pvs.show', $pv) }}" class="font-medium text-brand-600 hover:underline">Ouvrir</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">Aucun PV ne correspond à votre recherche.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="mt-4">{{ $pvs->links() }}</div>
</x-app-layout>
