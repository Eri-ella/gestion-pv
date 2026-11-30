<x-app-layout title="Dashboard">
    @php
        $pctNum = $attendus > 0 ? round($numerises / $attendus * 100) : 0;
        $pctVal = ($numerises + $brouillons) > 0 ? round($valides / max(1, $valides + $brouillons) * 100) : 0;
    @endphp

    {{-- Titre + date --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">
            Bonjour {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }} ! Voici l'état des PV de délibération
        </h1>
        <span class="rounded-lg border border-line bg-white px-4 py-2 text-sm text-slate-700">
            Aujourd'hui, {{ now()->translatedFormat('j M Y') }}
        </span>
    </div>

    {{-- Cartes de statistiques --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="PV numérisés" :value="$numerises" :badge="$pctNum . ' %'" :tone="$pctNum >= 50 ? 'green' : 'yellow'"
            :hint="'sur ' . $attendus . ' PV attendus'" />
        <x-stat-card label="PV validés" :value="$valides" :badge="$pctVal . ' %'" tone="blue"
            :hint="$brouillons . ' brouillon(s) en attente de validation'" />
        <x-stat-card label="Étudiants référencés" :value="number_format($etudiants, 0, ',', ' ')"
            :hint="'répartis dans ' . $promotionsAvecEtudiants . ' promotion(s)'" />
        <x-stat-card label="Taux de réussite global" :value="$tauxGlobal !== null ? number_format($tauxGlobal, 1, ',', ' ') . ' %' : '—'"
            :badge="$tauxGlobal !== null ? ($tauxGlobal >= 50 ? 'Satisfaisant' : 'À surveiller') : null"
            :tone="$tauxGlobal !== null && $tauxGlobal < 50 ? 'red' : 'green'"
            :hint="$admis . ' admis sur ' . $decisions . ' décision(s)'" />
    </div>

    {{-- Graphiques --}}
    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <x-card class="p-6 lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-slate-900">Taux de réussite par filière et par année</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Étudiants admis / étudiants avec décision</p>
                </div>
                @if (auth()->user()->isRole('administrateur', 'chef_departement'))
                    <x-btn variant="secondary" :href="route('statistiques.export')">Exporter</x-btn>
                @endif
            </div>

            @if (count($graphique['labels']))
                <div class="relative mt-4 h-72"><canvas id="chart-reussite"></canvas></div>
            @else
                <p class="mt-10 pb-10 text-center text-sm text-slate-500">Aucune décision enregistrée pour le moment.</p>
            @endif
        </x-card>

        <x-card class="p-6">
            <h2 class="font-semibold text-slate-900">Numérisation des PV</h2>
            <p class="mt-0.5 text-sm text-slate-500">{{ $pctNum }} % des PV attendus sont numérisés</p>

            @if ($attendus > 0)
                <div class="relative mx-auto mt-4 h-52 w-52"><canvas id="chart-numerisation"></canvas></div>
                <ul class="mt-5 space-y-2 text-sm">
                    <li class="flex items-center justify-between">
                        <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-brand-600"></span>Numérisés</span>
                        <span class="font-semibold">{{ $donut['numerises'] }}</span>
                    </li>
                    <li class="flex items-center justify-between">
                        <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-accent"></span>Restants à numériser</span>
                        <span class="font-semibold">{{ $donut['restants'] }}</span>
                    </li>
                </ul>
            @else
                <p class="mt-10 pb-10 text-center text-sm text-slate-500">Aucune promotion enregistrée.</p>
            @endif
        </x-card>
    </div>

    {{-- Listes --}}
    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <x-card class="overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between px-6 py-4">
                <h2 class="font-semibold text-slate-900">Derniers PV</h2>
                <a href="{{ route('pvs.index') }}" class="text-sm font-medium text-brand-600 hover:underline">Tout voir</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-6 py-2.5 font-medium">Référence</th>
                            <th class="px-6 py-2.5 font-medium">Promotion</th>
                            <th class="px-6 py-2.5 text-right font-medium">Résultats</th>
                            <th class="px-6 py-2.5 font-medium">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($recents as $pv)
                            <tr class="hover:bg-surface/60">
                                <td class="px-6 py-3 font-medium"><a href="{{ route('pvs.show', $pv) }}" class="text-slate-900 hover:text-brand-600">{{ $pv->reference }}</a></td>
                                <td class="px-6 py-3 text-slate-600">{{ $pv->promotion->libelle }}</td>
                                <td class="px-6 py-3 text-right">{{ $pv->resultats_count }}</td>
                                <td class="px-6 py-3"><x-badge-statut :statut="$pv->statut" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">Aucun PV pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card class="p-6">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-semibold text-slate-900">PV manquants</h2>
                <a href="{{ route('pvs.manquants') }}" class="text-sm font-medium text-brand-600 hover:underline">Tout voir</a>
            </div>
            @php $peutGererPvs = auth()->user()->isRole('administrateur', 'agent_scolarite'); @endphp
            @if ($sansPvCount === 0 && $sansScanCount === 0)
                <p class="mt-4 rounded-lg border border-brand-200 bg-brand-50 px-3 py-3 text-sm text-brand-800">
                    Tout est complet : chaque classe a son PV et chaque PV a son scan.
                </p>
            @else
                <div class="mt-4 space-y-5">
                    <section>
                        <h3 class="text-sm font-semibold text-slate-800">Classes sans PV ({{ $sansPvCount }})</h3>
                        <ul class="mt-2 space-y-2">
                            @forelse ($sansPv as $classe)
                                <li class="flex items-center justify-between gap-2 rounded-lg border border-line px-3 py-2 text-sm">
                                    <span class="truncate text-slate-700">{{ $classe->filiere->code }} · {{ $classe->niveau->libelle }} · Classe {{ $classe->classe }}</span>
                                    @if ($peutGererPvs)
                                        <x-btn variant="secondary" :href="route('pvs.create', ['promotion_id' => $classe->id])">Créer</x-btn>
                                    @endif
                                </li>
                            @empty
                                <li class="py-2 text-sm text-slate-500">Aucune classe sans PV.</li>
                            @endforelse
                        </ul>
                    </section>

                    <section>
                        <h3 class="text-sm font-semibold text-slate-800">PV sans scan ({{ $sansScanCount }})</h3>
                        <ul class="mt-2 space-y-2">
                            @forelse ($sansScan as $classe)
                                <li class="flex items-center justify-between gap-2 rounded-lg border border-line px-3 py-2 text-sm">
                                    <span class="truncate text-slate-700">{{ $classe->filiere->code }} · {{ $classe->niveau->libelle }} · Classe {{ $classe->classe }}</span>
                                    @if ($peutGererPvs && (auth()->user()->isRole('administrateur') || $classe->pv->statut === 'brouillon'))
                                        <x-btn variant="secondary" :href="route('pvs.edit', $classe->pv)">Ajouter le scan</x-btn>
                                    @endif
                                </li>
                            @empty
                                <li class="py-2 text-sm text-slate-500">Aucun PV sans scan.</li>
                            @endforelse
                        </ul>
                    </section>
                </div>
            @endif
        </x-card>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const css = getComputedStyle(document.documentElement);
            const couleur = (nom) => css.getPropertyValue('--color-' + nom).trim();
            const palette = [couleur('brand-600'), couleur('accent'), couleur('info'), couleur('danger'), couleur('brand-400')];

            const reussite = @js($graphique);
            const canvasReussite = document.getElementById('chart-reussite');
            if (canvasReussite) {
                new Chart(canvasReussite, {
                    type: 'bar',
                    data: {
                        labels: reussite.labels,
                        datasets: reussite.datasets.map((d, i) => ({
                            ...d,
                            backgroundColor: palette[i % palette.length],
                            borderRadius: 6,
                            maxBarThickness: 36,
                        })),
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { min: 0, max: 100, ticks: { callback: (v) => v + ' %' }, grid: { color: couleur('line') } },
                            x: { grid: { display: false } },
                        },
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                            tooltip: { callbacks: { label: (c) => `${c.dataset.label} : ${c.parsed.y} %` } },
                        },
                    },
                });
            }

            const donut = @js($donut);
            const canvasDonut = document.getElementById('chart-numerisation');
            if (canvasDonut) {
                new Chart(canvasDonut, {
                    type: 'doughnut',
                    data: {
                        labels: ['Numérisés', 'Restants à numériser'],
                        datasets: [{
                            data: [donut.numerises, donut.restants],
                            backgroundColor: [couleur('brand-600'), couleur('accent')],
                            borderWidth: 0,
                        }],
                    },
                    options: { cutout: '72%', plugins: { legend: { display: false } } },
                });
            }
        });
    </script>
</x-app-layout>
