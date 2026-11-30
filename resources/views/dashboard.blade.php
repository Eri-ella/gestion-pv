<x-app-layout>
    <x-slot name="header">Tableau de bord</x-slot>

    @php
        $pct = $stats['pv_attendus'] > 0 ? round(100 * $stats['pv_numerises'] / $stats['pv_attendus']) : 0;
    @endphp

    {{-- Date du jour et filtre de période (envoyé en GET : ?du=...&au=...) --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <p class="text-sm text-slate-500">Aujourd'hui : <span
                class="font-medium text-slate-700">{{ now()->translatedFormat('l d F Y') }}</span></p>
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <x-input-label for="du" value="Du" />
                <x-text-input id="du" type="date" name="du" class="mt-1" :value="request('du')" />
            </div>
            <div>
                <x-input-label for="au" value="Au" />
                <x-text-input id="au" type="date" name="au" class="mt-1" :value="request('au')" />
            </div>
            <x-btn>Appliquer</x-btn>
            @if (request('du') || request('au'))
                <x-btn variant="secondary" :href="route('dashboard')">Réinitialiser</x-btn>
            @endif
        </form>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="PV numérisés" :value="$stats['pv_numerises']" :hint="'sur ' . $stats['pv_attendus'] . ' attendus'" />
        <x-stat-card label="PV validés" :value="$stats['pv_total']" />
        <x-stat-card label="Étudiants référencés" :value="number_format($stats['etudiants'], 0, ',', ' ')" />
        <x-stat-card label="Taux de réussite global" :value="$stats['taux_global'] . ' %'" />
    </div>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold">Avancement de la numérisation</h2>
            <span class="text-sm text-slate-500">{{ $pct }} %</span>
        </div>
        <div class="mt-3 h-3 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-indigo-600" style="width: {{ $pct }}%"></div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">Taux de réussite par filière et par année</h2>
            <div class="space-y-3">
                @forelse ($tauxParFiliere as $t)
                    @php
                        // Compatible avec des tableaux ou des objets envoyés par le back
                        $tFiliere = data_get($t, 'filiere');
                        $tAnnee = data_get($t, 'annee');
                        $tTaux = (float) data_get($t, 'taux', 0);
                    @endphp
                    <div>
                        <div class="flex justify-between text-sm">
                            <span>{{ $tFiliere }} · {{ $tAnnee }}</span>
                            <span class="font-medium">{{ $tTaux }} %</span>
                        </div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $tTaux >= 50 ? 'bg-emerald-500' : 'bg-red-500' }}"
                                style="width: {{ min(100, max(0, $tTaux)) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Aucune donnée pour le moment.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-1 font-semibold">PV manquants</h2>
            <p class="mb-4 text-sm text-slate-500">Promotions sans PV de session normale.</p>
            <ul class="divide-y divide-slate-100">
                @forelse ($pvManquants as $p)
                    @php
                        $pId = data_get($p, 'id');
                        $pLib = data_get($p, 'libelle')
                            ?? trim(data_get($p, 'annee.libelle', data_get($p, 'annee', '')) . ' · '
                                . data_get($p, 'filiere.code', data_get($p, 'filiere', '')) . ' · '
                                . data_get($p, 'niveau.code', data_get($p, 'niveau', '')) . ' · '
                                . data_get($p, 'semestre.code', data_get($p, 'semestre', '')), ' ·');
                    @endphp
                    <li class="flex items-center justify-between py-2 text-sm">
                        <span>{{ $pLib }}</span>
                        @if ($pId && auth()->user()->isRole('administrateur', 'agent_scolarite'))
                            <a href="{{ route('pvs.create', ['promotion_id' => $pId]) }}"
                                class="text-indigo-600 hover:underline">Ajouter</a>
                        @endif
                    </li>
                @empty
                    <li class="py-2 text-sm text-emerald-700">Tous les PV attendus sont présents.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>