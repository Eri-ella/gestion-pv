@php
    $initial = old('membres') ?? (isset($pv) && $pv->membres->isNotEmpty()
        ? $pv->membres->map(fn ($m) => ['nom' => $m->nom, 'fonction' => $m->fonction, 'president' => $m->president])->values()->all()
        : [['nom' => '', 'fonction' => 'Président', 'president' => true]]);
    $presIdx = collect($initial)->search(fn ($m) => filter_var($m['president'] ?? false, FILTER_VALIDATE_BOOLEAN));
    $presIdx = $presIdx === false ? 0 : $presIdx;
    $selectedPromotion = old('promotion_id', $pv->promotion_id ?? ($promotionId ?? null));
    $ext = isset($pv) && $pv->fichier_path ? strtolower(pathinfo($pv->fichier_path, PATHINFO_EXTENSION)) : null;
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3"
    x-data="{
        membres: @js($initial),
        pres: {{ $presIdx }},
        apercu: null, type: null,
        ajouter() { this.membres.push({ nom: '', fonction: '', president: false }) },
        retirer(i) {
            this.membres.splice(i, 1);
            if (this.pres === i) this.pres = 0; else if (i < this.pres) this.pres--;
        },
        choisir(e) {
            const f = e.target.files[0];
            if (this.apercu) URL.revokeObjectURL(this.apercu);
            this.apercu = f ? URL.createObjectURL(f) : null;
            this.type = f ? f.type : null;
        },
    }">
    @csrf
    @if ($method ?? false) @method($method) @endif

    <div class="space-y-6 lg:col-span-2">
        <x-card class="space-y-4 p-6">
            <h2 class="font-semibold text-slate-900">Informations du PV</h2>

            <div>
                <x-input-label for="promotion_id" value="Promotion (année · filière · niveau)" />
                <x-select id="promotion_id" name="promotion_id" class="mt-1 w-full" required>
                    <option value="">— Choisir —</option>
                    @foreach ($promotions as $p)
                        <option value="{{ $p->id }}" @selected($selectedPromotion == $p->id)>{{ $p->libelle }}</option>
                    @endforeach
                </x-select>
                <x-input-error :messages="$errors->get('promotion_id')" class="mt-1" />
                @if ($promotions->isEmpty())
                    <p class="mt-1 text-xs text-slate-500">Aucune promotion disponible : elles sont créées automatiquement lors de l’import des résultats.</p>
                @endif
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="semestre" value="Semestre" />
                    <x-select id="semestre" name="semestre" class="mt-1 w-full" required>
                        @foreach (\App\Models\Pv::SEMESTRES as $s)
                            <option value="{{ $s }}" @selected(old('semestre', $pv->semestre ?? 'S1') === $s)>{{ $s === 'annuel' ? 'Annuel' : $s }}</option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('semestre')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="session" value="Session" />
                    <x-select id="session" name="session" class="mt-1 w-full" required>
                        @foreach (\App\Models\Pv::SESSIONS as $s)
                            <option value="{{ $s }}" @selected(old('session', $pv->session ?? 'normale') === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('session')" class="mt-1" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="reference" value="Référence" />
                    <x-text-input id="reference" name="reference" :value="old('reference', $pv->reference ?? '')" required class="mt-1 w-full"
                        placeholder="PV-2025-2026-GEST-1" />
                    <x-input-error :messages="$errors->get('reference')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="date_deliberation" value="Date de délibération" />
                    <x-text-input id="date_deliberation" type="date" name="date_deliberation"
                        :value="old('date_deliberation', isset($pv) ? $pv->date_deliberation?->format('Y-m-d') : '')" class="mt-1 w-full" />
                    <x-input-error :messages="$errors->get('date_deliberation')" class="mt-1" />
                </div>
            </div>
        </x-card>

        <x-card class="p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-semibold text-slate-900">Membres du jury</h2>
                    <p class="text-sm text-slate-500">Cochez le président du jury.</p>
                </div>
                <x-btn type="button" variant="secondary" @click="ajouter()"><x-icon name="plus" class="h-4 w-4" /> Ajouter</x-btn>
            </div>

            <div class="mt-4 space-y-3">
                <template x-for="(m, i) in membres" :key="i">
                    <div class="grid items-center gap-2 sm:grid-cols-[auto_1fr_1fr_auto]">
                        <label class="flex items-center gap-1.5 text-xs text-slate-600" title="Président du jury">
                            <input type="radio" name="_president" :checked="pres === i" @change="pres = i"
                                class="accent-brand-600">
                            Président
                        </label>
                        <input type="text" :name="`membres[${i}][nom]`" x-model="m.nom" placeholder="Nom et prénoms"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                        <input type="text" :name="`membres[${i}][fonction]`" x-model="m.fonction" placeholder="Fonction (ex. Enseignant)"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                        <input type="hidden" :name="`membres[${i}][president]`" :value="pres === i ? 1 : 0">
                        <button type="button" @click="retirer(i)" class="rounded-lg p-2 text-slate-400 hover:bg-slate-50 hover:text-danger" title="Retirer">
                            <x-icon name="x" class="h-4 w-4" />
                        </button>
                    </div>
                </template>
            </div>
            <x-input-error :messages="$errors->get('membres')" class="mt-2" />
        </x-card>
    </div>

    <div class="space-y-6">
        <x-card class="p-6">
            <h2 class="font-semibold text-slate-900">Scan du PV</h2>
            <p class="text-sm text-slate-500">PDF, JPG ou PNG — 10 Mo maximum.</p>

            <input type="file" name="fichier" accept=".pdf,.jpg,.jpeg,.png" @change="choisir($event)"
                class="mt-3 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100">
            <x-input-error :messages="$errors->get('fichier')" class="mt-1" />

            {{-- Aperçu du nouveau fichier --}}
            <div x-show="apercu" x-cloak class="mt-4">
                <template x-if="type && type.startsWith('image/')"><img :src="apercu" alt="Aperçu" class="w-full rounded-lg border border-line"></template>
                <template x-if="type === 'application/pdf'"><iframe :src="apercu" class="h-96 w-full rounded-lg border border-line"></iframe></template>
            </div>

            {{-- Fichier déjà enregistré --}}
            @if ($ext)
                <div x-show="!apercu" class="mt-4">
                    <p class="mb-2 text-xs text-slate-500">Fichier actuel (laisser vide pour le conserver)</p>
                    @if ($ext === 'pdf')
                        <iframe src="{{ route('pvs.fichier', $pv) }}" class="h-96 w-full rounded-lg border border-line"></iframe>
                    @else
                        <img src="{{ route('pvs.fichier', $pv) }}" alt="Scan du PV" class="w-full rounded-lg border border-line">
                    @endif
                </div>
            @endif
        </x-card>

        <div class="flex gap-2">
            <x-btn>Enregistrer</x-btn>
            <x-btn variant="secondary" :href="isset($pv) ? route('pvs.show', $pv) : route('pvs.index')">Annuler</x-btn>
        </div>
    </div>
</form>
