<x-app-layout title="Référentiels">
    <x-page-header title="Référentiels" subtitle="Années universitaires, départements, filières, niveaux et classes." />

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
            'classes' => ['titre' => 'Classes'],
        ];
    @endphp

    <div x-data="{ tab: '{{ $errors->has('annee_universitaire_id') || $errors->has('filiere_id') || $errors->has('niveau_id') || $errors->has('nombre') || $errors->has('source_id') || $errors->has('cible_id') ? 'classes' : array_key_first($types) }}' }">
        <div class="mb-6 flex flex-wrap gap-1 border-b border-line">
            @foreach ($types as $key => $t)
                <button type="button" @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'border-brand-600 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                    class="-mb-px border-b-2 px-4 py-2 text-sm font-medium">{{ $t['titre'] }}</button>
            @endforeach
        </div>

        @foreach ($types as $key => $t)
            @if ($key === 'classes')
                <div x-show="tab === '{{ $key }}'" x-cloak class="space-y-6">
                    <div class="grid gap-6 lg:grid-cols-2">
                        <x-card class="p-5">
                            <form method="POST" action="{{ route('referentiels.store', 'classes') }}" class="space-y-3">
                                @csrf
                                <h2 class="font-semibold text-slate-900">Ajouter des classes</h2>
                                <div>
                                    <x-input-label for="annee_universitaire_id" value="Année universitaire" />
                                    <x-select id="annee_universitaire_id" name="annee_universitaire_id" class="mt-1 w-full" required>
                                        <option value="">— Choisir —</option>
                                        @foreach ($annees as $annee)
                                            <option value="{{ $annee->id }}" @selected(old('annee_universitaire_id') == $annee->id)>{{ $annee->libelle }}</option>
                                        @endforeach
                                    </x-select>
                                    <x-input-error :messages="$errors->get('annee_universitaire_id')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="classes_filiere_id" value="Filière" />
                                    <x-select id="classes_filiere_id" name="filiere_id" class="mt-1 w-full" required>
                                        <option value="">— Choisir —</option>
                                        @foreach ($filieres as $filiere)
                                            <option value="{{ $filiere->id }}" @selected(old('filiere_id') == $filiere->id)>{{ $filiere->code }} — {{ $filiere->libelle }}</option>
                                        @endforeach
                                    </x-select>
                                    <x-input-error :messages="$errors->get('filiere_id')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="classes_niveau_id" value="Niveau" />
                                    <x-select id="classes_niveau_id" name="niveau_id" class="mt-1 w-full" required>
                                        <option value="">— Choisir —</option>
                                        @foreach ($niveaux as $niveau)
                                            <option value="{{ $niveau->id }}" @selected(old('niveau_id') == $niveau->id)>{{ $niveau->libelle }}</option>
                                        @endforeach
                                    </x-select>
                                    <x-input-error :messages="$errors->get('niveau_id')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="nombre" value="Nombre de classes" />
                                    <x-text-input id="nombre" type="number" name="nombre" :value="old('nombre', 1)" min="1" max="26" class="mt-1 w-full" required />
                                    <x-input-error :messages="$errors->get('nombre')" class="mt-1" />
                                    <p class="mt-1 text-xs text-slate-500">3 classes = A, B, C. Les classes déjà existantes sont ignorées.</p>
                                </div>
                                <x-btn>Ajouter</x-btn>
                            </form>
                        </x-card>

                        <x-card class="p-5">
                            <form method="POST" action="{{ route('referentiels.classes.copier') }}" class="space-y-3">
                                @csrf
                                <h2 class="font-semibold text-slate-900">Reprendre les classes d'une autre année</h2>
                                <div>
                                    <x-input-label for="source_id" value="Année source" />
                                    <x-select id="source_id" name="source_id" class="mt-1 w-full" required>
                                        <option value="">— Choisir —</option>
                                        @foreach ($annees as $annee)
                                            <option value="{{ $annee->id }}" @selected(old('source_id') == $annee->id)>{{ $annee->libelle }}</option>
                                        @endforeach
                                    </x-select>
                                    <x-input-error :messages="$errors->get('source_id')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="cible_id" value="Année cible" />
                                    <x-select id="cible_id" name="cible_id" class="mt-1 w-full" required>
                                        <option value="">— Choisir —</option>
                                        @foreach ($annees as $annee)
                                            <option value="{{ $annee->id }}" @selected(old('cible_id') == $annee->id)>{{ $annee->libelle }}</option>
                                        @endforeach
                                    </x-select>
                                    <x-input-error :messages="$errors->get('cible_id')" class="mt-1" />
                                </div>
                                <x-btn>Reprendre les classes</x-btn>
                            </form>
                        </x-card>
                    </div>

                    <x-card class="overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-5 py-3 font-medium">Classe</th>
                                        <th class="px-5 py-3 text-right font-medium">PV</th>
                                        <th class="px-5 py-3 text-right font-medium">Étudiants</th>
                                        <th class="px-5 py-3"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @php $groupe = null; @endphp
                                    @forelse ($classes as $classe)
                                        @php
                                            $cle = $classe->annee->libelle.'|'.$classe->niveau->id.'|'.$classe->filiere->id;
                                        @endphp
                                        @if ($cle !== $groupe)
                                            <tr class="bg-surface">
                                                <td colspan="4" class="px-5 py-2 text-xs font-semibold text-slate-600">
                                                    {{ $classe->annee->libelle }} · {{ $classe->niveau->libelle }} · {{ $classe->filiere->code }} — {{ $classe->filiere->libelle }}
                                                </td>
                                            </tr>
                                            @php $groupe = $cle; @endphp
                                        @endif
                                        <tr>
                                            <td class="px-5 py-2.5">{{ $classe->filiere->code }} · {{ $classe->niveau->libelle }} · Classe {{ $classe->classe }}</td>
                                            <td class="px-5 py-2.5 text-right">{{ $classe->pvs_count }}</td>
                                            <td class="px-5 py-2.5 text-right">{{ $classe->etudiants_count }}</td>
                                            <td class="px-5 py-2.5 text-right">
                                                <form method="POST" action="{{ route('referentiels.destroy', ['classes', $classe->id]) }}"
                                                    onsubmit="return confirm('Supprimer cet élément ? Impossible s’il est déjà utilisé par un PV.')">
                                                    @csrf @method('DELETE')
                                                    <button class="text-sm text-danger hover:underline">Supprimer</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Aucune classe : ajoutez-en ci-dessus.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-card>
                </div>
            @else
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
            @endif
        @endforeach
    </div>
</x-app-layout>
