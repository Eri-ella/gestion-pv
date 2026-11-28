<x-app-layout title="Étudiants">
    <x-page-header title="Étudiants" subtitle="Étudiants référencés dans les procès-verbaux." />

    <form method="GET" class="mb-4 flex max-w-xl gap-2">
        <x-text-input name="q" :value="request('q')" placeholder="Nom, prénoms ou matricule" class="w-full" />
        <x-btn>Rechercher</x-btn>
    </form>

    <x-card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Matricule</th>
                        <th class="px-5 py-3 font-medium">Nom et prénoms</th>
                        <th class="px-5 py-3 font-medium">Promotion</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($etudiants as $e)
                        <tr class="hover:bg-surface/60">
                            <td class="px-5 py-3 font-mono text-xs">{{ $e->matricule }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $e->nom }} {{ $e->prenoms }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $e->promotion->libelle }}</td>
                            <td class="px-5 py-3 text-right"><a href="{{ route('etudiants.show', $e) }}" class="font-medium text-brand-600 hover:underline">Voir le parcours</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-12 text-center text-slate-500">Aucun étudiant trouvé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
    <div class="mt-4">{{ $etudiants->links() }}</div>
</x-app-layout>
