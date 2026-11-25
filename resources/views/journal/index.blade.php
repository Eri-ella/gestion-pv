<x-app-layout>
    <x-slot name="header">Journal d'activité</x-slot>

    @php
        $evenements = $evenements ?? collect([
            (object) [
                'date' => now()->subHours(2),
                'utilisateur' => 'Aminata Exemple',
                'action' => 'Connexion',
                'cible' => 'Compte utilisateur',
                'details' => 'Connexion réussie',
                'ip' => '192.0.2.10',
            ],
            (object) [
                'date' => now()->subDay(),
                'utilisateur' => 'Koffi Exemple',
                'action' => 'Création',
                'cible' => 'PV PV-2025-001',
                'details' => 'Procès-verbal créé',
                'ip' => '192.0.2.20',
            ],
        ]);
        $actions = $actions ?? $evenements->pluck('action')->unique()->values();
    @endphp

    <form method="GET" action="{{ route('journal.index') }}"
        class="mb-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <x-input-label for="action" value="Action" />
            <x-select id="action" name="action" class="mt-1 w-full">
                <option value="">Toutes les actions</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                @endforeach
            </x-select>
        </div>
        <div>
            <x-input-label for="date_debut" value="Du" />
            <x-text-input id="date_debut" type="date" name="date_debut" :value="request('date_debut')"
                class="mt-1 w-full" />
        </div>
        <div>
            <x-input-label for="date_fin" value="Au" />
            <x-text-input id="date_fin" type="date" name="date_fin" :value="request('date_fin')"
                class="mt-1 w-full" />
        </div>
        <div class="flex items-end gap-2">
            <x-btn>Filtrer</x-btn>
            <x-btn variant="secondary" :href="route('journal.index')">Réinitialiser</x-btn>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Utilisateur</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Cible</th>
                    <th class="px-4 py-3">Détails</th>
                    <th class="px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($evenements as $evenement)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">{{ $evenement->date->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $evenement->utilisateur }}</td>
                        <td class="px-4 py-3">{{ $evenement->action }}</td>
                        <td class="px-4 py-3">{{ $evenement->cible }}</td>
                        <td class="px-4 py-3">{{ $evenement->details }}</td>
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ $evenement->ip }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            Aucune activité ne correspond aux filtres.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if (method_exists($evenements, 'links'))
        <div class="mt-4">{{ $evenements->withQueryString()->links() }}</div>
    @endif
</x-app-layout>
