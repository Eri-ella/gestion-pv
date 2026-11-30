<x-app-layout>
    <x-slot name="header">Utilisateurs</x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white lg:col-span-2">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Utilisateur</th>
                        <th class="px-4 py-3">Rôle</th>
                        <th class="px-4 py-3">Département</th>
                        <th class="px-4 py-3">Statut</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr>
                            <td class="px-4 py-3">
                                <span class="block font-medium">{{ $user->name }}</span>
                                <span class="text-xs text-slate-500">{{ $user->email }}</span>
                            </td>
                            <td class="px-4 py-3">{{ str_replace('_', ' ', $user->role?->libelle ?? '—') }}</td>
                            <td class="px-4 py-3">{{ $user->departement?->libelle ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $user->actif ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $user->actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('utilisateurs.toggle', $user) }}">
                                    @csrf
                                    @if (auth()->id() !== $user->id)
                                        <button class="text-indigo-600 hover:underline">
                                            {{ $user->actif ? 'Désactiver' : 'Activer' }}
                                        </button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">Aucun utilisateur.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $users->withQueryString()->links() }}</div>
        </div>

        <form method="POST" action="{{ route('utilisateurs.store') }}" x-data="{ role: '{{ old('role_id') }}' }"
            class="space-y-3 rounded-xl border border-slate-200 bg-white p-5">
            @csrf
            <h2 class="font-semibold">Ajouter un utilisateur</h2>
            <div>
                <x-input-label for="name" value="Nom complet" />
                <x-text-input id="name" name="name" class="mt-1 w-full" :value="old('name')" required />
            </div>
            <div>
                <x-input-label for="email" value="Adresse e-mail" />
                <x-text-input id="email" type="email" name="email" class="mt-1 w-full" :value="old('email')" required />
            </div>
            <div>
                <x-input-label for="password" value="Mot de passe" />
                <x-text-input id="password" type="password" name="password" class="mt-1 w-full" required />
            </div>
            <div>
                <x-input-label for="role_id" value="Rôle" />
                <x-select id="role_id" name="role_id" class="mt-1 w-full" x-model="role" required>
                    <option value="">Choisir…</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}">{{ str_replace('_', ' ', $role->libelle) }}</option>
                    @endforeach
                </x-select>
            </div>
            <div x-show="['{{ $roles->firstWhere('libelle', 'chef_departement')?->id }}'].includes(String(role))" x-cloak>
                <x-input-label for="departement_id" value="Département" />
                <x-select id="departement_id" name="departement_id" class="mt-1 w-full">
                    <option value="">Choisir…</option>
                    @foreach ($departements as $departement)
                        <option value="{{ $departement->id }}" @selected(old('departement_id') == $departement->id)>
                            {{ $departement->libelle }}
                        </option>
                    @endforeach
                </x-select>
            </div>
            <x-input-error :messages="$errors->all()" />
            <x-btn>Créer</x-btn>
        </form>
    </div>
</x-app-layout>
