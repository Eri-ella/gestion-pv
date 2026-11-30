<x-app-layout title="PV manquants">
    <x-page-header title="PV manquants" subtitle="Classes sans PV et PV sans scan pour l’année sélectionnée." />

    @php $peutGererPvs = auth()->user()->isRole('administrateur', 'agent_scolarite'); @endphp

    <x-card class="mb-6 p-4">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="w-full sm:max-w-xs">
                <x-input-label for="annee_id" value="Année universitaire" />
                <x-select id="annee_id" name="annee_id" class="mt-1 w-full">
                    @foreach ($annees as $annee)
                        <option value="{{ $annee->id }}" @selected((string) $anneeId === (string) $annee->id)>{{ $annee->libelle }}</option>
                    @endforeach
                </x-select>
            </div>
            <x-btn>Afficher</x-btn>
        </form>
    </x-card>

    <div class="space-y-6">
        <x-card class="overflow-hidden">
            <div class="border-b border-line px-6 py-4">
                <h2 class="font-semibold text-slate-900">Classes sans PV ({{ $classesSansPv->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Classe</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @php $groupe = null; @endphp
                        @forelse ($classesSansPv as $classe)
                            @php $cle = $classe->niveau->id.'|'.$classe->filiere->id; @endphp
                            @if ($cle !== $groupe)
                                <tr class="bg-surface">
                                    <td colspan="2" class="px-5 py-2 text-xs font-semibold text-slate-600">
                                        {{ $classe->niveau->libelle }} · {{ $classe->filiere->code }} — {{ $classe->filiere->libelle }}
                                    </td>
                                </tr>
                                @php $groupe = $cle; @endphp
                            @endif
                            <tr>
                                <td class="px-5 py-2.5">{{ $classe->filiere->code }} · {{ $classe->niveau->libelle }} · Classe {{ $classe->classe }}</td>
                                <td class="px-5 py-2.5 text-right">
                                    @if ($peutGererPvs)
                                        <x-btn variant="secondary" :href="route('pvs.create', ['promotion_id' => $classe->id])">Créer</x-btn>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-5 py-10 text-center text-slate-500">Aucune classe sans PV.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card class="overflow-hidden">
            <div class="border-b border-line px-6 py-4">
                <h2 class="font-semibold text-slate-900">PV sans scan ({{ $pvsSansScan->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Classe</th>
                            <th class="px-5 py-3 font-medium">Statut</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @php $groupe = null; @endphp
                        @forelse ($pvsSansScan as $classe)
                            @php $cle = $classe->niveau->id.'|'.$classe->filiere->id; @endphp
                            @if ($cle !== $groupe)
                                <tr class="bg-surface">
                                    <td colspan="3" class="px-5 py-2 text-xs font-semibold text-slate-600">
                                        {{ $classe->niveau->libelle }} · {{ $classe->filiere->code }} — {{ $classe->filiere->libelle }}
                                    </td>
                                </tr>
                                @php $groupe = $cle; @endphp
                            @endif
                            <tr>
                                <td class="px-5 py-2.5">{{ $classe->filiere->code }} · {{ $classe->niveau->libelle }} · Classe {{ $classe->classe }}</td>
                                <td class="px-5 py-2.5"><x-badge-statut :statut="$classe->pv->statut" /></td>
                                <td class="px-5 py-2.5 text-right">
                                    @if ($peutGererPvs && (auth()->user()->isRole('administrateur') || $classe->pv->statut === 'brouillon'))
                                        <x-btn variant="secondary" :href="route('pvs.edit', $classe->pv)">Ajouter le scan</x-btn>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-10 text-center text-slate-500">Aucun PV sans scan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-app-layout>
