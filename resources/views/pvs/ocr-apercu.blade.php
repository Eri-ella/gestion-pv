<x-app-layout title="Aperçu OCR">
    <x-page-header title="Aperçu de la lecture OCR" :subtitle="$pv->reference">
        <x-slot:actions>
            <x-btn variant="secondary" :href="route('pvs.show', $pv)">Retour au PV</x-btn>
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-4 p-4">
        <p class="text-sm text-slate-700">
            Vérifiez et corrigez les lignes avant de confirmer. Aucune donnée ne sera enregistrée avant votre confirmation.
        </p>
    </x-card>

    <x-card class="overflow-hidden">
        @if (count($lignes))
            <form method="POST" action="{{ route('pvs.ocr.confirm', $pv) }}">
                @csrf
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-medium">Matricule</th>
                                <th class="px-4 py-3 font-medium">Nom</th>
                                <th class="px-4 py-3 font-medium">Prénoms</th>
                                <th class="px-4 py-3 font-medium">Moyenne</th>
                                <th class="px-4 py-3 font-medium">Crédits validés</th>
                                <th class="px-4 py-3 font-medium">Décision</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($lignes as $index => $ligne)
                                <tr class="{{ $ligne['erreurs'] ? 'bg-accent/20' : '' }}">
                                    <td class="min-w-40 px-4 py-3">
                                        <input type="hidden" name="lignes[{{ $index }}][ligne]" value="{{ $ligne['ligne'] }}">
                                        @if ($ligne['erreurs'])
                                            <span class="mb-1 block text-xs font-medium text-amber-800">À vérifier</span>
                                        @endif
                                        <x-text-input name="lignes[{{ $index }}][matricule]" :value="$ligne['matricule']" class="w-full" />
                                    </td>
                                    <td class="min-w-40 px-4 py-3">
                                        <x-text-input name="lignes[{{ $index }}][nom]" :value="$ligne['nom']" class="w-full" />
                                    </td>
                                    <td class="min-w-40 px-4 py-3">
                                        <x-text-input name="lignes[{{ $index }}][prenoms]" :value="$ligne['prenoms']" class="w-full" />
                                    </td>
                                    <td class="min-w-32 px-4 py-3">
                                        <x-text-input name="lignes[{{ $index }}][moyenne]" :value="$ligne['moyenne']" class="w-full" />
                                    </td>
                                    <td class="min-w-32 px-4 py-3">
                                        <x-text-input name="lignes[{{ $index }}][credits_valides]" :value="$ligne['credits_valides']" class="w-full" />
                                    </td>
                                    <td class="min-w-40 px-4 py-3">
                                        <x-select name="lignes[{{ $index }}][decision]" class="w-full">
                                            <option value="">—</option>
                                            <option value="admis" @selected($ligne['decision'] === 'admis')>Admis</option>
                                            <option value="ajourne" @selected($ligne['decision'] === 'ajourne')>Ajourné</option>
                                            <option value="rattrapage" @selected($ligne['decision'] === 'rattrapage')>Rattrapage</option>
                                        </x-select>
                                    </td>
                                </tr>
                                @if ($ligne['erreurs'])
                                    <tr class="bg-accent/20">
                                        <td colspan="6" class="px-4 pb-3 text-xs text-amber-900">
                                            {{ implode(' ', $ligne['erreurs']) }}
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap gap-2 border-t border-line px-5 py-4">
                    <x-btn>Confirmer l’import des résultats</x-btn>
                    <x-btn variant="secondary" :href="route('pvs.show', $pv)">Annuler</x-btn>
                </div>
            </form>
        @else
            <p class="px-6 py-10 text-center text-sm text-slate-500">
                Aucune ligne de résultat détectée. Vérifiez le scan avant de réessayer.
            </p>
        @endif
    </x-card>

    <x-card class="mt-4 p-5">
        <details>
            <summary class="cursor-pointer text-sm font-medium text-brand-600">Afficher le texte brut lu sur le scan</summary>
            <pre class="mt-3 max-h-96 overflow-auto whitespace-pre-wrap rounded-lg bg-surface p-4 text-xs text-slate-700">{{ $texte }}</pre>
        </details>
    </x-card>
</x-app-layout>
