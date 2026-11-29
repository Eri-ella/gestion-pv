<x-app-layout title="Aperçu de l’import">
    <x-page-header title="Aperçu avant import" subtitle="Rien n’est enregistré tant que vous n’avez pas confirmé." />

    <div class="space-y-6">
        @foreach ($apercus as $a)
            <x-card class="overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $a['nom'] }}</p>
                        <p class="text-sm text-slate-500">
                            {{ $a['cible'] }}
                            · {{ $a['pv_existe'] ? 'PV existant : les résultats seront ajoutés ou mis à jour' : 'Un nouveau PV (brouillon) sera créé' }}
                        </p>
                    </div>
                    @if ($a['erreur_fichier'])
                        <span class="rounded-full bg-danger/10 px-2.5 py-0.5 text-xs font-medium text-danger">Fichier illisible</span>
                    @else
                        <div class="flex gap-2 text-xs font-medium">
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-slate-700">{{ $a['total'] }} ligne(s)</span>
                            <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-brand-700">{{ $a['valides'] }} valide(s)</span>
                            <span class="rounded-full {{ $a['rejetees'] ? 'bg-danger/10 text-danger' : 'bg-slate-100 text-slate-500' }} px-2.5 py-0.5">{{ $a['rejetees'] }} en erreur</span>
                        </div>
                    @endif
                </div>

                @if ($a['erreur_fichier'])
                    <p class="border-t border-line px-6 py-4 text-sm text-danger">{{ $a['erreur_fichier'] }}</p>
                @else
                    <div class="max-h-96 overflow-auto border-t border-line">
                        <table class="min-w-full text-sm">
                            <thead class="sticky top-0 bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Ligne</th>
                                    <th class="px-4 py-2 font-medium">Matricule</th>
                                    <th class="px-4 py-2 font-medium">Nom et prénoms</th>
                                    <th class="px-4 py-2 text-right font-medium">Moyenne</th>
                                    <th class="px-4 py-2 text-right font-medium">Crédits</th>
                                    <th class="px-4 py-2 font-medium">Décision</th>
                                    <th class="px-4 py-2 font-medium">Contrôle</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach (array_slice($a['lignes'], 0, 300) as $l)
                                    <tr class="{{ $l['erreurs'] ? 'bg-danger/5' : '' }}">
                                        <td class="px-4 py-2 text-slate-500">{{ $l['ligne'] }}</td>
                                        <td class="px-4 py-2">{{ $l['matricule'] ?: '—' }}</td>
                                        <td class="px-4 py-2">{{ trim($l['nom'].' '.$l['prenoms']) ?: '—' }}</td>
                                        <td class="px-4 py-2 text-right">{{ $l['moyenne'] !== '' ? $l['moyenne'] : '—' }}</td>
                                        <td class="px-4 py-2 text-right">{{ $l['credits_valides'] !== '' ? $l['credits_valides'] : '—' }}</td>
                                        <td class="px-4 py-2">{{ $l['decision'] ?: '—' }}</td>
                                        <td class="px-4 py-2 text-xs">
                                            @if ($l['erreurs'])
                                                <span class="text-danger">{{ implode(' ', $l['erreurs']) }}</span>
                                            @else
                                                <span class="text-brand-700">OK</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (count($a['lignes']) > 300)
                        <p class="border-t border-line px-6 py-2 text-xs text-slate-500">Seules les 300 premières lignes sont affichées ; toutes sont traitées à l’import.</p>
                    @endif
                @endif
            </x-card>
        @endforeach

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('pvs.import.confirm') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <x-btn :disabled="$importables === 0" :class="$importables === 0 ? 'opacity-50 pointer-events-none' : ''">
                    Confirmer l’import ({{ $importables }} ligne(s) valide(s))
                </x-btn>
            </form>
            <form method="POST" action="{{ route('pvs.import.cancel') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <x-btn variant="secondary">Annuler</x-btn>
            </form>
        </div>
        @if ($importables === 0)
            <p class="text-sm text-slate-500">Aucune ligne valide : corrigez vos fichiers puis recommencez.</p>
        @else
            <p class="text-sm text-slate-500">Les lignes en erreur seront ignorées ; le rapport final les listera.</p>
        @endif
    </div>
</x-app-layout>
