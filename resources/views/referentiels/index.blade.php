<x-app-layout>
    <x-slot name="header">Référentiels</x-slot>

    @php
        $departements = $departements ?? collect([
            (object) ['id' => 1, 'code' => 'SEG', 'libelle' => 'Sciences économiques et de gestion'],
            (object) ['id' => 2, 'code' => 'ST', 'libelle' => 'Sciences et technologies'],
        ]);
        $annees = $annees ?? collect([
            (object) ['id' => 1, 'libelle' => '2025-2026', 'date_debut' => '2025-09-01', 'date_fin' => '2026-07-31'],
        ]);
        $filieres = $filieres ?? collect([
            (object) ['id' => 1, 'code' => 'EGP', 'libelle' => 'Économie et gestion des projets', 'departement' => $departements->first()],
        ]);
        $niveaux = $niveaux ?? collect([
            (object) ['id' => 1, 'code' => 'L1', 'libelle' => 'Licence 1'],
            (object) ['id' => 2, 'code' => 'L2', 'libelle' => 'Licence 2'],
        ]);
        $types = [
            'departements' => ['Départements', $departements, [['code', 'Code', 'text'], ['libelle', 'Libellé', 'text']]],
            'annees' => ['Années académiques', $annees, [['libelle', 'Libellé (2025-2026)', 'text'], ['date_debut', 'Début', 'date'], ['date_fin', 'Fin', 'date']]],
            'filieres' => ['Filières', $filieres, [['code', 'Code', 'text'], ['libelle', 'Libellé', 'text'], ['departement_id', 'Département', 'departement']]],
            'niveaux' => ['Niveaux', $niveaux, [['code', 'Code (L1, M2…)', 'text'], ['libelle', 'Libellé', 'text']]],
        ];
    @endphp

    <div x-data="{ tab: '{{ array_key_first($types) }}' }">
        <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200">
            @foreach ($types as $key => [$titre])
                <button type="button" @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                    class="-mb-px border-b-2 px-4 py-2 text-sm font-medium">{{ $titre }}</button>
            @endforeach
        </div>

        @foreach ($types as $key => [$titre, $items, $champs])
            <div x-show="tab === '{{ $key }}'" x-cloak class="grid gap-6 lg:grid-cols-3">
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white lg:col-span-2">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                            <tr>
                                @foreach ($champs as $champ)
                                    <th class="px-4 py-3">{{ $champ[1] }}</th>
                                @endforeach
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($items as $item)
                                <tr>
                                    @foreach ($champs as $champ)
                                        <td class="px-4 py-2">
                                            @if ($champ[2] === 'departement')
                                                {{ $item->departement?->libelle }}
                                            @else
                                                {{ $item->{$champ[0]} }}
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-4 py-2 text-right">
                                        <form method="POST" action="{{ route('referentiels.destroy', [$key, $item->id]) }}"
                                            onsubmit="return confirm('Supprimer cet élément ?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-btn variant="danger">Supprimer</x-btn>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($champs) + 1 }}" class="px-4 py-8 text-center text-slate-500">
                                        Aucun élément.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <form method="POST" action="{{ route('referentiels.store', $key) }}"
                    class="space-y-3 rounded-xl border border-slate-200 bg-white p-5">
                    @csrf
                    <h2 class="font-semibold">Ajouter {{ strtolower($titre) }}</h2>
                    @foreach ($champs as [$name, $label, $type])
                        <div>
                            <x-input-label :for="$key . '_' . $name" :value="$label" />
                            @if ($type === 'departement')
                                <x-select :id="$key . '_' . $name" :name="$name" class="mt-1 w-full" required>
                                    <option value="">Choisir un département</option>
                                    @foreach ($departements as $departement)
                                        <option value="{{ $departement->id }}"
                                            @selected(old($name) == $departement->id)>
                                            {{ $departement->libelle }}
                                        </option>
                                    @endforeach
                                </x-select>
                            @else
                                <x-text-input :id="$key . '_' . $name" :type="$type" :name="$name"
                                    :value="old($name)" class="mt-1 w-full" required />
                            @endif
                            <x-input-error :messages="$errors->get($name)" class="mt-1" />
                        </div>
                    @endforeach
                    <x-btn>Enregistrer</x-btn>
                </form>
            </div>
        @endforeach
    </div>
</x-app-layout>
