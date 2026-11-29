<x-app-layout title="Importer des résultats">
    <x-page-header title="Importer des résultats"
        subtitle="Excel (.xlsx, .xls) ou CSV : un ou plusieurs fichiers, avec aperçu avant import." />

    {{-- Rapport de l'import précédent --}}
    @if (session('import_rapport'))
        <x-card class="mb-6 p-6">
            <h2 class="font-semibold text-slate-900">Rapport d’import</h2>
            <div class="mt-3 space-y-3">
                @foreach (session('import_rapport') as $r)
                    <div class="rounded-lg border border-line p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-medium text-slate-900">{{ $r['nom'] }}</p>
                                <p class="text-xs text-slate-500">{{ $r['cible'] }}</p>
                            </div>
                            @if ($r['erreur'])
                                <span class="rounded-full bg-danger/10 px-2.5 py-0.5 text-xs font-medium text-danger">Échec</span>
                            @else
                                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700">
                                    {{ $r['importees'] }} importée(s) · {{ count($r['rejets']) }} rejetée(s)
                                </span>
                            @endif
                        </div>
                        @if ($r['erreur'])
                            <p class="mt-2 text-sm text-danger">{{ $r['erreur'] }}</p>
                        @elseif (count($r['rejets']))
                            <details class="mt-2 text-sm text-slate-600">
                                <summary class="cursor-pointer text-brand-600">Voir les lignes rejetées</summary>
                                <ul class="mt-1 list-inside list-disc">
                                    @foreach ($r['rejets'] as $rej)
                                        <li>Ligne {{ $rej['ligne'] }} : {{ $rej['message'] }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                        @if ($r['pv'])
                            <a href="{{ route('pvs.show', $r['pv']) }}" class="mt-2 inline-block text-sm font-medium text-brand-600 hover:underline">Ouvrir le PV</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-card class="p-6 lg:col-span-2">
            <form method="POST" action="{{ route('pvs.import.store') }}" enctype="multipart/form-data" class="space-y-5"
                x-data="{
                    defaut: @js($defaut),
                    fichiers: [],
                    survol: false,
                    ajouter(liste) {
                        for (const f of Array.from(liste)) {
                            if (!/\.(csv|txt|xlsx|xls)$/i.test(f.name)) continue;
                            this.fichiers.push({ file: f, ...this.defaut });
                        }
                        this.sync();
                    },
                    retirer(i) { this.fichiers.splice(i, 1); this.sync(); },
                    sync() {
                        const dt = new DataTransfer();
                        this.fichiers.forEach(x => dt.items.add(Alpine.raw(x).file));
                        this.$refs.input.files = dt.files;
                    },
                    appliquer() {
                        this.fichiers.forEach(x => Object.assign(x, this.defaut));
                    },
                    taille(f) { return f.size > 1048576 ? (f.size / 1048576).toFixed(1) + ' Mo' : Math.max(1, Math.round(f.size / 1024)) + ' Ko'; },
                }">
                @csrf

                {{-- Valeurs par défaut appliquées aux nouveaux fichiers --}}
                <div>
                    <h2 class="font-semibold text-slate-900">1. Promotion concernée</h2>
                    <p class="text-sm text-slate-500">Ces choix s’appliquent aux fichiers ajoutés ensuite ; vous pouvez les ajuster fichier par fichier.</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <x-input-label for="d_annee" value="Année universitaire" />
                            <x-select id="d_annee" x-model="defaut.annee_id" class="mt-1 w-full">
                                <option value="">— Choisir —</option>
                                @foreach ($annees as $a)<option value="{{ $a->id }}">{{ $a->libelle }}</option>@endforeach
                            </x-select>
                        </div>
                        <div>
                            <x-input-label for="d_filiere" value="Filière" />
                            <x-select id="d_filiere" x-model="defaut.filiere_id" class="mt-1 w-full">
                                <option value="">— Choisir —</option>
                                @foreach ($filieres as $f)<option value="{{ $f->id }}">{{ $f->code }} — {{ $f->libelle }}</option>@endforeach
                            </x-select>
                        </div>
                        <div>
                            <x-input-label for="d_niveau" value="Niveau" />
                            <x-select id="d_niveau" x-model="defaut.niveau_id" class="mt-1 w-full">
                                <option value="">— Choisir —</option>
                                @foreach ($niveaux as $n)<option value="{{ $n->id }}">{{ $n->libelle }}</option>@endforeach
                            </x-select>
                        </div>
                        <div>
                            <x-input-label for="d_semestre" value="Semestre" />
                            <x-select id="d_semestre" x-model="defaut.semestre" class="mt-1 w-full">
                                @foreach ($semestres as $s)<option value="{{ $s }}">{{ $s === 'annuel' ? 'Annuel' : $s }}</option>@endforeach
                            </x-select>
                        </div>
                        <div>
                            <x-input-label for="d_session" value="Session" />
                            <x-select id="d_session" x-model="defaut.session" class="mt-1 w-full">
                                @foreach ($sessions as $s)<option value="{{ $s }}">{{ ucfirst($s) }}</option>@endforeach
                            </x-select>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Si la promotion n’existe pas encore pour cette année, cette filière et ce niveau, elle est créée automatiquement, ainsi que le PV.</p>
                </div>

                {{-- Dépôt de fichiers --}}
                <div>
                    <h2 class="font-semibold text-slate-900">2. Fichiers</h2>
                    <label @dragover.prevent="survol = true" @dragleave.prevent="survol = false" @drop.prevent="survol = false; ajouter($event.dataTransfer.files)"
                        :class="survol ? 'border-brand-600 bg-brand-50' : 'border-slate-300 bg-surface'"
                        class="mt-3 flex cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed px-4 py-8 text-center transition">
                        <x-icon name="upload" class="h-6 w-6 text-brand-600" />
                        <span class="text-sm font-medium text-slate-700">Glissez-déposez vos fichiers ici ou cliquez pour parcourir</span>
                        <span class="text-xs text-slate-500">.xlsx, .xls, .csv — 10 Mo maximum par fichier, 20 fichiers maximum</span>
                        <input x-ref="input" type="file" name="fichiers[]" multiple accept=".csv,.txt,.xlsx,.xls" class="sr-only"
                            @change="ajouter($event.target.files)">
                    </label>
                    <x-input-error :messages="$errors->get('fichiers')" class="mt-1" />

                    <div class="mt-4 space-y-3">
                        <template x-for="(x, i) in fichiers" :key="i">
                            <div class="rounded-lg border border-line p-3">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-sm font-medium text-slate-900" x-text="x.file.name"></p>
                                    <div class="flex items-center gap-3">
                                        <span class="text-xs text-slate-500" x-text="taille(x.file)"></span>
                                        <button type="button" @click="retirer(i)" class="text-slate-400 hover:text-danger" title="Retirer">
                                            <x-icon name="x" class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                                <div class="mt-2 grid gap-2 sm:grid-cols-3 lg:grid-cols-5">
                                    <select :name="`lignes[${i}][annee_id]`" x-model="x.annee_id" required title="Année" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                                        <option value="">Année…</option>
                                        @foreach ($annees as $a)<option value="{{ $a->id }}">{{ $a->libelle }}</option>@endforeach
                                    </select>
                                    <select :name="`lignes[${i}][filiere_id]`" x-model="x.filiere_id" required title="Filière" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                                        <option value="">Filière…</option>
                                        @foreach ($filieres as $f)<option value="{{ $f->id }}">{{ $f->code }}</option>@endforeach
                                    </select>
                                    <select :name="`lignes[${i}][niveau_id]`" x-model="x.niveau_id" required title="Niveau" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                                        <option value="">Niveau…</option>
                                        @foreach ($niveaux as $n)<option value="{{ $n->id }}">{{ $n->libelle }}</option>@endforeach
                                    </select>
                                    <select :name="`lignes[${i}][semestre]`" x-model="x.semestre" title="Semestre" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                                        @foreach ($semestres as $s)<option value="{{ $s }}">{{ $s === 'annuel' ? 'Annuel' : $s }}</option>@endforeach
                                    </select>
                                    <select :name="`lignes[${i}][session]`" x-model="x.session" title="Session" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                                        @foreach ($sessions as $s)<option value="{{ $s }}">{{ ucfirst($s) }}</option>@endforeach
                                    </select>
                                </div>
                            </div>
                        </template>
                        <p x-show="fichiers.length === 0" class="text-sm text-slate-500">Aucun fichier ajouté.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-btn x-bind:disabled="fichiers.length === 0" x-bind:class="fichiers.length === 0 && 'opacity-50 pointer-events-none'">
                        <x-icon name="search" class="h-4 w-4" /> Analyser et prévisualiser
                    </x-btn>
                    <button type="button" x-show="fichiers.length > 1" x-cloak @click="appliquer()"
                        class="text-sm font-medium text-brand-600 hover:underline">Appliquer les choix ci-dessus à tous les fichiers</button>
                </div>
            </form>
        </x-card>

        <x-card class="p-6">
            <h2 class="font-semibold text-slate-900">Format attendu</h2>
            <p class="mt-2 text-sm text-slate-600">Première ligne = noms des colonnes :</p>
            <pre class="mt-3 overflow-x-auto rounded-lg bg-surface p-3 text-xs text-slate-700">matricule;nom;prenoms;moyenne;credits_valides;decision
2026001;AGBO;Jean;12,5;30;admis</pre>
            <ul class="mt-3 list-inside list-disc space-y-1 text-xs text-slate-500">
                <li><b>matricule</b> et <b>moyenne</b> sont obligatoires.</li>
                <li><b>nom</b> et <b>prenoms</b> sont requis pour un nouvel étudiant.</li>
                <li><b>decision</b> : admis, ajourne ou rattrapage.</li>
                <li>Séparateur CSV : virgule, point-virgule ou tabulation (détecté automatiquement).</li>
                <li>Un matricule en double dans le même fichier est rejeté.</li>
            </ul>
            <div class="mt-4 flex flex-wrap gap-2">
                <x-btn variant="secondary" :href="route('pvs.import.modele', 'csv')">Modèle CSV</x-btn>
                @if ($excelDispo)
                    <x-btn variant="secondary" :href="route('pvs.import.modele', 'xlsx')">Modèle Excel</x-btn>
                @endif
            </div>
            @unless ($excelDispo)
                <p class="mt-3 rounded-lg bg-accent/20 p-3 text-xs text-slate-700">
                    La lecture d’Excel nécessite <code>composer require phpoffice/phpspreadsheet</code>. En attendant, utilisez le format CSV.
                </p>
            @endunless
        </x-card>
    </div>
</x-app-layout>
