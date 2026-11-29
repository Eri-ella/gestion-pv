<x-app-layout>
    <x-slot name="header">Journal des consultations et modifications</x-slot>

    <form method="GET" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-2 lg:grid-cols-5">
        <x-select name="user_id">
            <option value="">Tous les utilisateurs</option>
            @foreach ($users as $u)
            <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option> @endforeach
        </x-select>
        <x-select name="action">
            <option value="">Toutes les actions</option>
            @foreach (['connexion', 'deconnexion', 'consultation', 'creation', 'modification', 'validation', 'archivage', 'suppression', 'import', 'export', 'partage'] as $a)
                <option value="{{ $a }}" @selected(request('action') === $a)>{{ ucfirst($a) }}</option>
            @endforeach
        </x-select>
        <x-text-input type="date" name="du" :value="request('du')" />
        <x-text-input type="date" name="au" :value="request('au')" />
        <x-btn>Filtrer</x-btn>
    </form>

    <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Utilisateur</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Élément</th>
                    <th class="px-4 py-3">Détails</th>
                    <th class="px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($journaux as $j)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-2">{{ $j->date_action->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-2">{{ $j->user?->name ?? '—' }}</td>
                        <td class="px-4 py-2 capitalize">{{ $j->action }}</td>
                        <td class="px-4 py-2">{{ $j->entite }} @if ($j->entite_id) #{{ $j->entite_id }} @endif</td>
                        <td class="px-4 py-2 text-slate-500">{{ $j->details }}</td>
                        <td class="px-4 py-2 font-mono text-xs">{{ $j->adresse_ip }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">Aucune entrée.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $journaux->withQueryString()->links() }}</div>
</x-app-layout>