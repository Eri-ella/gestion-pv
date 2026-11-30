<x-app-layout>
    <x-slot name="header">Tableau de bord</x-slot>

    @php
        $pct = $stats['pv_attendus'] > 0 ? round(100 * $stats['pv_numerises'] / $stats['pv_attendus']) : 0;
    @endphp

    {{-- Date du jour et filtre de période (envoyé en GET : ?du=...&au=...) --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <p class="page-sub">{{ ucfirst(now()->translatedFormat('l d F Y')) }}</p>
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

    {{-- Chiffres clés : une seule bande --}}
    <section class="stat-strip">
        <x-stat-card label="PV numérisés" :value="$stats['pv_numerises']" :hint="'sur ' . $stats['pv_attendus'] . ' attendus'" />
        <x-stat-card label="PV validés" :value="$stats['pv_total']" />
        <x-stat-card label="Étudiants référencés" :value="number_format($stats['etudiants'], 0, ',', ' ')" />
        <x-stat-card label="Taux de réussite global" :value="$stats['taux_global'] . ' %'" />
    </section>

    <section class="panel mt-6">
        <div class="mb-3 flex items-baseline justify-between gap-4">
            <h2>Avancement de la numérisation</h2>
            <span class="text-sm font-medium" style="color: var(--muted)">{{ $pct }} %</span>
        </div>
        <div class="meter" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
            <span style="width: {{ $pct }}%"></span>
        </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="panel">
            <h2>Taux de réussite par filière et par année</h2>
            <div class="mt-5 space-y-4">
                @forelse ($tauxParFiliere as $t)
                    @php
                        // Compatible avec des tableaux ou des objets envoyés par le back
                        $tFiliere = data_get($t, 'filiere');
                        $tAnnee = data_get($t, 'annee')
                            ?? data_get($t, 'annee_libelle')
                            ?? data_get($t, 'annee_academique')
                            ?? data_get($t, 'annee.libelle')
                            ?? data_get($t, 'libelle_annee');
                        $tTaux = (float) data_get($t, 'taux', 0);
                    @endphp
                    <div>
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span>{{ $tFiliere }}@if ($tAnnee) <span style="color: var(--muted)">·
                            {{ $tAnnee }}</span>@endif</span>
                            <span class="font-semibold tabular-nums">{{ $tTaux }} %</span>
                        </div>
                        <div class="meter meter-thin mt-1.5">
                            <span
                                style="width: {{ min(100, max(0, $tTaux)) }}%; background: {{ $tTaux >= 50 ? 'var(--forest)' : 'var(--bad)' }}"></span>
                        </div>
                    </div>
                @empty
                    <p class="text-sm" style="color: var(--muted)">Aucune donnée pour le moment.</p>
                @endforelse
            </div>
        </section>

        <section class="panel">
            <h2>PV manquants</h2>
            <p class="panel-sub">Promotions sans PV de session normale.</p>
            <ul class="mt-4 divide-y" style="--tw-divide-opacity: 1">
                @forelse ($pvManquants as $p)
                    @php
                        $pId = data_get($p, 'id');
                        $pLib = data_get($p, 'libelle')
                            ?? trim(data_get($p, 'annee.libelle', data_get($p, 'annee', '')) . ' · '
                                . data_get($p, 'filiere.code', data_get($p, 'filiere', '')) . ' · '
                                . data_get($p, 'niveau.code', data_get($p, 'niveau', '')) . ' · '
                                . data_get($p, 'semestre.code', data_get($p, 'semestre', '')), ' ·');
                    @endphp
                    <li class="flex items-center justify-between py-2.5 text-sm" style="border-color: var(--line)">
                        <span>{{ $pLib }}</span>
                        @if ($pId && auth()->user()->isRole('administrateur', 'agent_scolarite'))
                            <a href="{{ route('pvs.create', ['promotion_id' => $pId]) }}"
                                class="font-medium text-indigo-600 hover:underline">Ajouter</a>
                        @endif
                    </li>
                @empty
                    <li class="py-2.5 text-sm font-medium" style="color: var(--ok)">Tous les PV attendus sont présents.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-app-layout>