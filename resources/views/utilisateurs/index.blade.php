<x-app-layout>
    <x-slot name="header">Utilisateurs</x-slot>

    @php
        $roles = $roles ?? collect([
            (object) ['id' => 1, 'libelle' => 'administrateur'],
            (object) ['id' => 2, 'libelle' => 'chef_departement'],
            (object) ['id' => 3, 'libelle' => 'agent_scolarite'],
        ]);
        $departements = $departements ?? collect([
            (object) ['id' => 1, 'libelle' => 'Sciences économiques et de gestion'],
            (object) ['id' => 2, 'libelle' => 'Sciences et technologies'],
        ]);
        $users = $users ?? collect([
            (object) [
                'id' => 1,
                'name' => 'Aminata Exemple',
                'email' => 'aminata@example.test',
                'role' => $roles->first(),
                'departement' => null,
                'actif' => true,
            ],
            (object) [
                'id' => 2,
                'name' => 'Koffi Exemple',
                'email' => 'koffi@example.test',
                'role' => $roles->get(1),
                'departement' => $departements->first(),
                'actif' => true,
            ],
        ]);
        $selectedRole = $roles->firstWhere('id', old('role_id'));
    @endphp

    <div x-data="{ form: false, role: @js($selectedRole?->libelle) }">
        <div class="mb-4 flex justify-end">
            <x-btn type="button" @click="form = !form">Nouvel utilisateur</x-btn>
        </div>

        <form x-show="form" x-cloak method="POST" action="{{ route('utilisateurs.store') }}"
            class="mb-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <div>
                <x-input-label for="name" value="Nom" />
                <x-text-input id="name" name="name" :value="old('name')" class="mt-1 w-full" required />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="email" value="E-mail" />
                <x-text-input id="email" type="email" name="email" :value="old('email')"
                    class="mt-1 w-full" required />
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="password" value="Mot de passe" />
                <x-text-input id="password" type="password" name="password" class="mt-1 w-full" required />
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="role_id" value="Rôle" />
                <x-select id="role_id" name="role_id" class="mt-1 w-full"
                    @change="role = $event.target.selectedOptions[0].dataset.role" required>
                    <option value="" data-role="">Choisir un rôle</option>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption->id }}" data-role="{{ $roleOption->libelle }}"
                            @selected(old('role_id') == $roleOption->id)>
                            {{ str_replace('_', ' ', ucfirst($roleOption->libelle)) }}
                        </option>
                    @endforeach
                </x-select>
                <x-input-error :messages="$errors->get('role_id')" class="mt-1" />
            </div>
            <div x-show="role === 'chef_departement'" x-cloak>
                <x-input-label for="departement_id" value="Département" />
                <x-select id="departement_id" name="departement_id" class="mt-1 w-full"
                    x-bind:required="role === 'chef_departement'"
                    x-bind:disabled="role !== 'chef_departement'">
                    <option value="">Choisir un département</option>
                    @foreach ($departements as $departement)
                        <option value="{{ $departement->id }}"
                            @selected(old('departement_id') == $departement->id)>
                            {{ $departement->libelle }}
                        </option>
                    @endforeach
                </x-select>
                <x-input-error :messages="$errors->get('departement_id')" class="mt-1" />
            </div>
            <div class="sm:col-span-2 lg:col-span-4"><x-btn>Créer le compte</x-btn></div>
        </form>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Nom</th>
                    <th class="px-4 py-3">E-mail</th>
                    <th class="px-4 py-3">Rôle</th>
                    <th class="px-4 py-3">Département</th>
                    <th class="px-4 py-3">État</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3 capitalize">{{ str_replace('_', ' ', $user->role?->libelle) }}</td>
                        <td class="px-4 py-3">{{ $user->departement?->libelle ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $user->actif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                {{ $user->actif ? 'Actif' : 'Désactivé' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($user->id !== auth()->id())
                                <form method="POST" action="{{ route('utilisateurs.toggle', $user->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-btn variant="secondary">{{ $user->actif ? 'Désactiver' : 'Activer' }}</x-btn>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">Aucun utilisateur enregistré.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
