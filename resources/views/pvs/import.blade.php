<x-app-layout title="Importer des résultats">
    <x-page-header title="Importer des résultats" subtitle="Le PV de la promotion est créé automatiquement s'il n'existe pas encore." />

    <div class="grid gap-6 lg:grid-cols-3">
        <x-card class="p-6 lg:col-span-2">
            <form method="POST" action="{{ route('pvs.import.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <x-input-label for="promotion_id" value="Promotion (année · filière · niveau)" />
                    <x-select id="promotion_id" name="promotion_id" class="mt-1 w-full" required>
                        <option value="">— Choisir —</option>
                        @foreach ($promotions as $p)
                            <option value="{{ $p->id }}" @selected(old('promotion_id', $promotionId) == $p->id)>{{ $p->libelle }}</option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('promotion_id')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="fichier" value="Fichier CSV" />
                    <input id="fichier" type="file" name="fichier" accept=".csv,.txt" required
                        class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100">
                    <x-input-error :messages="$errors->get('fichier')" class="mt-1" />
                </div>
                <x-btn><x-icon name="upload" class="h-4 w-4" /> Importer</x-btn>
            </form>
        </x-card>

        <x-card class="p-6">
            <h2 class="font-semibold text-slate-900">Format attendu</h2>
            <p class="mt-2 text-sm text-slate-600">Première ligne = noms des colonnes, séparées par des virgules :</p>
            <pre class="mt-3 overflow-x-auto rounded-lg bg-surface p-3 text-xs text-slate-700">matricule,nom,prenoms,moyenne,credits_valides,decision
2025001,AGBO,Jean,12.5,30,admis</pre>
            <ul class="mt-3 list-inside list-disc space-y-1 text-xs text-slate-500">
                <li><b>matricule</b> et <b>moyenne</b> sont obligatoires.</li>
                <li><b>nom</b> et <b>prenoms</b> sont requis pour un nouvel étudiant.</li>
                <li><b>decision</b> : admis, ajourne ou rattrapage.</li>
            </ul>
        </x-card>
    </div>
</x-app-layout>
