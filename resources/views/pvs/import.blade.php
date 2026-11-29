<x-app-layout>
    <x-slot name="header">Résultats du PV {{ $pv->reference }}</x-slot>

    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-1 font-semibold">Importer des fichiers</h2>
            <p class="mb-4 text-sm text-slate-500">Fichiers Excel (.xlsx, .xls, .ods), CSV, TSV ou TXT avec une ligne
                d'en-tête. Tu peux en déposer plusieurs à la fois.</p>

            <div class="mb-4 overflow-x-auto rounded-md bg-slate-50 p-3 text-xs">
                <p class="mb-1 font-medium">Colonnes attendues :</p>
                <code>matricule ; nom ; prenoms ; moyenne ; credits_valides ; decision</code>
                <p class="mt-2 text-slate-500">Valeurs de decision : admis, ajourne, rattrapage, exclu.</p>
            </div>

            <form method="POST" action="{{ route('pvs.import.store', $pv) }}" enctype="multipart/form-data"
                class="space-y-4" x-data="{
                      files: [], over: false,
                      add(list) {
                          for (const f of Array.from(list)) {
                              if (!this.files.some(x => x.name === f.name && x.size === f.size)) this.files.push(f);
                          }
                          this.sync();
                      },
                      remove(i) { this.files.splice(i, 1); this.sync(); },
                      sync() {
                          const dt = new DataTransfer();
                          this.files.forEach(f => dt.items.add(f));
                          this.$refs.input.files = dt.files;
                      },
                      taille(o) { return o > 1048576 ? (o / 1048576).toFixed(1) + ' Mo' : Math.ceil(o / 1024) + ' Ko'; }
                  }">
                @csrf

                <div @click="$refs.input.click()" @dragover.prevent="over = true" @dragleave.prevent="over = false"
                    @drop.prevent="over = false; add($event.dataTransfer.files)"
                    :class="over ? 'border-indigo-500 bg-indigo-50' : 'border-slate-300 bg-slate-50'"
                    class="cursor-pointer rounded-xl border-2 border-dashed p-8 text-center transition">
                    <p class="font-medium text-slate-700">Glisse tes fichiers ici</p>
                    <p class="text-sm text-slate-500">ou clique pour parcourir</p>
                    <p class="mt-2 text-xs text-slate-400">.xlsx, .xls, .csv, .tsv, .txt, .ods</p>
                    <input x-ref="input" type="file" name="fichiers[]" multiple class="hidden"
                        accept=".xlsx,.xls,.csv,.tsv,.txt,.ods" @change="add($event.target.files)">
                </div>

                <ul class="space-y-2" x-show="files.length" x-cloak>
                    <template x-for="(f, i) in files" :key="f.name + f.size">
                        <li
                            class="flex items-center justify-between rounded-md border border-slate-200 bg-white px-3 py-2 text-sm">
                            <span><span x-text="f.name"></span> <span class="text-xs text-slate-400"
                                    x-text="taille(f.size)"></span></span>
                            <button type="button" @click="remove(i)" class="text-red-600">✕</button>
                        </li>
                    </template>
                </ul>

                <x-input-error :messages="$errors->get('fichiers')" />
                <x-input-error :messages="$errors->get('fichiers.*')" />
                <x-btn x-bind:disabled="!files.length">Importer <span x-show="files.length"
                        x-text="'(' + files.length + ')'" class="ml-1"></span></x-btn>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">Ajouter un étudiant manuellement</h2>
            <form method="POST" action="{{ route('pvs.resultats.store', $pv) }}" class="grid gap-3 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <x-input-label for="matricule" value="Matricule" />
                    <x-text-input id="matricule" name="matricule" class="mt-1 w-full" :value="old('matricule')"
                        required />
                </div>
                <div>
                    <x-input-label for="nom" value="Nom" />
                    <x-text-input id="nom" name="nom" class="mt-1 w-full" :value="old('nom')" required />
                </div>
                <div>
                    <x-input-label for="prenoms" value="Prénoms" />
                    <x-text-input id="prenoms" name="prenoms" class="mt-1 w-full" :value="old('prenoms')" required />
                </div>
                <div>
                    <x-input-label for="moyenne" value="Moyenne /20" />
                    <x-text-input id="moyenne" type="number" step="0.01" min="0" max="20" name="moyenne"
                        class="mt-1 w-full" :value="old('moyenne')" />
                </div>
                <div>
                    <x-input-label for="credits_valides" value="Crédits validés" />
                    <x-text-input id="credits_valides" type="number" min="0" name="credits_valides" class="mt-1 w-full"
                        :value="old('credits_valides')" />
                </div>
                <div class="sm:col-span-2">
                    <x-input-label for="decision" value="Décision" />
                    <x-select id="decision" name="decision" class="mt-1 w-full" required>
                        <option value="admis">Admis</option>
                        <option value="ajourne">Ajourné</option>
                        <option value="rattrapage">Rattrapage</option>
                        <option value="exclu">Exclu</option>
                    </x-select>
                </div>
                <div class="sm:col-span-2"><x-btn>Ajouter</x-btn></div>
            </form>
        </div>
    </div>

    <div class="mt-6"><x-btn variant="secondary" :href="route('pvs.show', $pv)">Retour au PV</x-btn></div>
</x-app-layout>