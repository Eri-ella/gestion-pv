<x-app-layout title="Utilisateurs">
    @php $chefId = $roles->firstWhere('libelle', 'chef_departement')?->id; @endphp
    <x-page-header title="Utilisateurs" subtitle="Comptes et rôles d'accès à l'application." />

    <div x-data="{ form: {{ $errors->any() ? 'true' : 'false' }}, role: '{{ old('role_id') }}', chef: {{ $chefId ?? 'null' }} }">
        <div class="mb-4 flex justify-end">
            <x-btn type="button" @click="form = !form"><x-icon name="plus" class="h-4 w-4" /> Nouvel utilisateur</x-btn>
        </div>

        <x-card x-show="form" x-cloak class="mb-6 p-5">
            <form method="POST" action="{{ route('utilisateurs.store') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @csrf
                <div><x-input-label for="name" value="Nom" /><x-text-input id="name" name="name" :value="old('name')" class="mt-1 w-full" required /></div>
                <div><x-input-label for="email" value="E-mail" /><x-text-input id="email" type="email" name="email" :value="old('email')" class="mt-1 w-full" required /></div>
                <div><x-input-label for="password" value="Mot de passe (8 car. min.)" /><x-text-input id="password" type="password" name="password" class="mt-1 w-full" required /></div>
                <div>
                    <x-input-label for="role_id" value="Rôle" />
                    <x-select id="role_id" name="role_id" x-model="role" class="mt-1 w-full" required>
                        <option value="">— Choisir —</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r->id }}">{{ ucfirst(str_replace('_', ' ', $r->libelle)) }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div x-show="chef !== null && role == chef" x-cloak class="sm:col-span-2">
                    <x-input-label for="departement_id" value="Département (chef de département)" />
                    <x-select id="departement_id" name="departement_id" class="mt-1 w-full">
                        <option value="">— Choisir —</option>
                        @foreach ($departements as $d)
                            <option value="{{ $d->id }}" @selected(old('departement_id') == $d->id)>{{ $d->code }} — {{ $d->libelle }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div class="flex gap-2 sm:col-span-2 lg:col-span-4">
                    <x-btn>Créer le compte</x-btn>
                    <x-btn type="button" variant="secondary" @click="form = false">Annuler</x-btn>
                </div>
            </form>
        </x-card>
    </div>

    <x-card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-surface text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nom</th>
                        <th class="px-5 py-3 font-medium">E-mail</th>
                        <th class="px-5 py-3 font-medium">Rôle</th>
                        <th class="px-5 py-3 font-medium">État</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $u->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $u->email }}</td>
                            <td class="px-5 py-3 capitalize">
                                {{ str_replace('_', ' ', $u->role?->libelle) }}
                                @if ($u->departement)<span class="text-xs normal-case text-slate-500">({{ $u->departement->code }})</span>@endif
                            </td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $u->actif ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-600' }}">{{ $u->actif ? 'Actif' : 'Désactivé' }}</span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                @if ($u->id !== auth()->id())
                                    <div class="flex items-center justify-end gap-4">
                                        <form method="POST" action="{{ route('utilisateurs.toggle', $u) }}"
                                            onsubmit="return confirm('{{ $u->actif ? 'Suspendre' : 'Réactiver' }} le compte de {{ addslashes($u->name) }} ?')">
                                            @csrf
                                            <button class="text-sm font-medium text-brand-600 hover:underline">{{ $u->actif ? 'Désactiver' : 'Activer' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('utilisateurs.destroy', $u) }}"
                                            onsubmit="return confirm('Supprimer définitivement le compte de {{ addslashes($u->name) }} ? Cette action est irréversible.')">
                                            @csrf @method('DELETE')
                                            <button class="text-sm font-medium text-danger hover:underline">Supprimer</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">Vous</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
    <div class="mt-4">{{ $users->links() }}</div>
</x-app-layout>
