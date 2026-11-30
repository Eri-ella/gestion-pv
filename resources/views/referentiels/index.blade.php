<x-app-layout>
    <x-slot name="header">Référentiels</x-slot>

    @php
        $types = [
            'annees'       => ['Années académiques', $annees,       [['libelle', 'Libellé (2026-2027)', 'text']]],
            'departements' => ['Départements',       $departements, [['code', 'Code', 'text'], ['libelle', 'Libellé', 'text']]],
            'filieres'     => ['Filières',           $filieres,     [['code', 'Code', 'text'], ['libelle', 'Libellé', 'text'], ['departement_id', 'Département', 'select']]],
            'niveaux'      => ['Niveaux',            $niveaux,      [['code', 'Code', 'text'], ['libelle', 'Libellé', 'text'], ['ordre', 'Ordre', 'number']]],
        ];
        $routeCourante = \Illuminate\Support\Facades\Route::has('referentiels.courante');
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
                                @foreach ($champs as $c) <th class="px-4 py-3">{{ $c[1] }}</th> @endforeach
                                @if ($key === 'annees') <th class="px-4 py-3">Statut</th> @endif
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($items as $item)
                                <tr>
                                    @foreach ($champs as $c)
                                        @php
                                            $v = $c[0] === 'departement_id'
                                                ? ($item->departement?->libelle ?? '—')
                                                : $item->{$c[0]};
                                        @endphp
                                        <td class="px-4 py-2">{{ $v instanceof \Carbon\Carbon ? $v->format('d/m/Y') : $v }}</td>
                                    @endforeach

                                    @if ($key === 'annees')
                                        <td class="px-4 py-2">
                                            @if ($item->courante ?? false)
                                                <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800">Année courante</span>
                                            @elseif ($routeCourante)
                                                <form method="POST" action="{{ route('referentiels.courante', $item->id) }}">
                                                    @csrf @method('PATCH')
                                                    <button class="text-xs text-indigo-600 hover:underline">Définir comme courante</button>
                                                </form>
                                            @endif
                                        </td>
                                    @endif

                                    <td class="px-4 py-2 text-right">
                                        <form method="POST" action="{{ route('referentiels.destroy', [$key, $item->id]) }}" onsubmit="return confirm('Supprimer cet élément ?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($champs) + 2 }}" class="px-4 py-8 text-center text-slate-500">Aucun élément.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <form method="POST" action="{{ route('referentiels.store', $key) }}" class="space-y-3 rounded-xl border border-slate-200 bg-white p-5"
                      @if ($key === 'annees')
                      x-data="{ err: '' }"
                      @submit="const m = $el.elements['libelle'].value.match(/^(\d{4})-(\d{4})$/);
                               if (!m || Number(m[2]) !== Number(m[1]) + 1) { $event.preventDefault(); err = 'Le libellé doit avoir la forme 2026-2027 (écart de 1 an exactement).'; } else { err = ''; }"
                      @endif>
                    @csrf
                    <h2 class="font-semibold">Ajouter</h2>
                    @foreach ($champs as [$name, $label, $type])
                        <div>
                            <x-input-label :for="$key.'_'.$name" :value="$label" />
                            @if ($type === 'select')
                                <x-select :id="$key.'_'.$name" name="departement_id" class="mt-1 w-full" required>
                                    <option value="">Choisir…</option>
                                    @foreach ($departements as $departement)
                                        <option value="{{ $departement->id }}">{{ $departement->libelle }}</option>
                                    @endforeach
                                </x-select>
                            @else
                                <x-text-input :id="$key.'_'.$name" :type="$type" :name="$name" class="mt-1 w-full" required />
                            @endif
                        </div>
                    @endforeach
                    @if ($key === 'annees') <p x-show="err" x-cloak x-text="err" class="text-sm text-red-600"></p> @endif
                    <x-btn>Enregistrer</x-btn>
                </form>
            </div>
        @endforeach
    </div>
</x-app-layout>