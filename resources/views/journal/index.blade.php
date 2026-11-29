<x-app-layout title="Journal">
    <x-page-header title="Journal d'activité" subtitle="Traçabilité des actions effectuées dans l'application." />

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <x-select name="action" class="w-64">
            <option value="">Toutes les actions</option>
            @foreach ($actions as $a)
                <option value="{{ $a }}" @selected($action === $a)>{{ $a }}</option>
            @endforeach
        </x-select>
        <x-select name="user_id" class="w-56">
            <option value="">Tous les utilisateurs</option>
            @foreach ($utilisateurs as $u)
                <option value="{{ $u->id }}" @selected((string) $userId === (string) $u->id)>{{ $u->name }}</option>
            @endforeach
        </x-select>
        <x-text-input type="date" name="du" :value="$du" title="Du" />
        <x-text-input type="date" name="au" :value="$au" title="Au" />
        <x-btn>Filtrer</x-btn>
        <x-btn variant="secondary" :href="route('journal.index')">Réinitialiser</x-btn>
    </form>

    <x-card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Date</th>
                        <th class="px-5 py-3 font-medium">Utilisateur</th>
                        <th class="px-5 py-3 font-medium">Action</th>
                        <th class="px-5 py-3 font-medium">Cible</th>
                        <th class="px-5 py-3 font-medium">Détails</th>
                        <th class="px-5 py-3 font-medium">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($evenements as $e)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-2.5 text-slate-600">{{ $e->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-2.5">{{ $e->user?->name ?? '—' }}</td>
                            <td class="px-5 py-2.5"><span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-mono text-xs text-brand-700">{{ $e->action }}</span></td>
                            <td class="px-5 py-2.5">{{ $e->cible ?? '—' }}</td>
                            <td class="px-5 py-2.5 text-slate-600">{{ $e->details ?? '—' }}</td>
                            <td class="px-5 py-2.5 font-mono text-xs text-slate-500">{{ $e->ip }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Aucun évènement.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
    <div class="mt-4">{{ $evenements->links() }}</div>
</x-app-layout>
