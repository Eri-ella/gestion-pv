<x-app-layout title="Référentiels">
    <x-page-header title="Référentiels" subtitle="Années universitaires, départements, filières et niveaux." />

    @php
        $types = [
            'annees' => [
                'titre' => 'Années universitaires', 'items' => $annees,
                'cols' => [['libelle', 'Libellé'], ['courante', 'Courante', 'bool']],
                'champs' => [['libelle', 'Libellé (ex. 2026-2027)', 'text'], ['courante', 'Année courante', 'checkbox']],
            ],
            'departements' => [
                'titre' => 'Départements', 'items' => $departements,
                'cols' => [['code', 'Code'], ['libelle', 'Libellé']],
                'champs' => [['code', 'Code', 'text'], ['libelle', 'Libellé', 'text']],
            ],
            'filieres' => [
                'titre' => 'Filières', 'items' => $filieres,
                'cols' => [['code', 'Code'], ['libelle', 'Libellé'], ['departement.libelle', 'Département']],
                'champs' => [['departement_id', 'Département', 'select'], ['code', 'Code', 'text'], ['libelle', 'Libellé', 'text']],
            ],
            'niveaux' => [
                'titre' => 'Niveaux', 'items' => $niveaux,
                'cols' => [['ordre', 'Ordre'], ['libelle', 'Libellé']],
                'champs' => [['ordre', 'Ordre (1, 2, 3…)', 'number'], ['libelle', 'Libellé (ex. Licence 1)', 'text']],
            ],
        ];
    @endphp

    <div x-data="{ tab: '{{ array_key_first($types) }}' }">
        <div class="mb-6 flex flex-wrap gap-1 border-b border-line">
            @foreach ($types as $key => $t)
                <button type="button" @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'border-brand-600 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                    class="-mb-px border-b-2 px-4 py-2 text-sm font-medium">{{ $t['titre'] }}</button>
            @endforeach
        </div>

        @foreach ($types as $key => $t)
            <div x-show="tab === '{{ $key }}'" x-cloak class="grid gap-6 lg:grid-cols-3">
                <x-card class="overflow-hidden lg:col-span-2">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    @foreach ($t['cols'] as $c)
                                        <th class="px-5 py-3 font-medium">{{ $c[1] }}</th>
                                    @endforeach
                                    <th class="px-5 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @forelse ($t['items'] as $item)
                                    <tr>
                                        @foreach ($t['cols'] as $c)
                                            <td class="px-5 py-2.5">
                                                @if (($c[2] ?? null) === 'bool')
                                                    @if (data_get($item, $c[0]))<span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700">Oui</span>@else<span class="text-slate-400">—</span>@endif
                                                @else
                                                    {{ data_get($item, $c[0]) ?? '—' }}
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="px-5 py-2.5 text-right"><div class="flex items-center justify-end gap-4">
                                            @if ($key === 'annees' && ! $item->courante)
                                                <form method="POST" action="{{ route('referentiels.courante', $item->id) }}"
                                                    onsubmit="return confirm('Définir {{ $item->libelle }} comme année courante ?')">
                                                    @csrf
                                                    <button class="text-sm font-medium text-brand-600 hover:underline">Définir courante</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('referentiels.destroy', [$key, $item->id]) }}"
                                                onsubmit="return confirm('Supprimer cet élément ? Impossible s’il est déjà utilisé par un PV.')">
                                                @csrf @method('DELETE')
                                                <button class="text-sm text-danger hover:underline">Supprimer</button>
                                            </form>
                                        </div></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ count($t['cols']) + 1 }}" class="px-5 py-10 text-center text-slate-500">Aucun élément.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>

                <x-card class="p-5">
                    <form method="POST" action="{{ route('referentiels.store', $key) }}" class="space-y-3">
                        @csrf
                        <h2 class="font-semibold text-slate-900">Ajouter</h2>
                        @foreach ($t['champs'] as [$name, $label, $type])
                            <div>
                                @if ($type === 'checkbox')
                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input type="checkbox" name="{{ $name }}" value="1" class="rounded border-slate-300 accent-brand-600"> {{ $label }}
                                    </label>
                                @elseif ($type === 'select')
                                    <x-input-label :for="$key . '_' . $name" :value="$label" />
                                    <x-select :id="$key . '_' . $name" :name="$name" class="mt-1 w-full" required>
                                        <option value="">— Choisir —</option>
                                        @foreach ($departements as $d)
                                            <option value="{{ $d->id }}">{{ $d->code }} — {{ $d->libelle }}</option>
                                        @endforeach
                                    </x-select>
                                @else
                                    <x-input-label :for="$key . '_' . $name" :value="$label" />
                                    <x-text-input :id="$key . '_' . $name" :type="$type" :name="$name" class="mt-1 w-full" required />
                                    @if ($key === 'annees' && $name === 'libelle')
                                        <p class="mt-1 text-xs text-slate-500">Format AAAA-AAAA, et l’année qui suit la dernière existante (ex. 2026-2027).</p>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                        <x-btn>Enregistrer</x-btn>
                    </form>
                </x-card>
            </div>
        @endforeach
    </div>
</x-app-layout>
