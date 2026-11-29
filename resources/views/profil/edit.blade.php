<x-app-layout title="Mon profil">
    <x-page-header title="Mon profil" subtitle="Vos informations de connexion.">
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card class="p-6">
            <h2 class="font-semibold text-slate-900">Informations</h2>
            <form method="POST" action="{{ route('profil.update') }}" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <div>
                    <x-input-label for="name" value="Nom" />
                    <x-text-input id="name" name="name" :value="old('name', $user->name)" required class="mt-1 w-full" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="email" value="Adresse e-mail" />
                    <x-text-input id="email" type="email" name="email" :value="old('email', $user->email)" required class="mt-1 w-full" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>
                <dl class="grid grid-cols-2 gap-3 rounded-lg bg-surface p-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Rôle</dt>
                        <dd class="font-medium capitalize text-slate-800">{{ str_replace('_', ' ', $user->role?->libelle) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Département</dt>
                        <dd class="font-medium text-slate-800">{{ $user->departement?->libelle ?? '—' }}</dd>
                    </div>
                </dl>
                <x-btn>Enregistrer</x-btn>
            </form>
        </x-card>

        <x-card class="p-6">
            <h2 class="font-semibold text-slate-900">Mot de passe</h2>
            <form method="POST" action="{{ route('profil.password') }}" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <div>
                    <x-input-label for="current_password" value="Mot de passe actuel" />
                    <x-text-input id="current_password" type="password" name="current_password" autocomplete="current-password" required class="mt-1 w-full" />
                    <x-input-error :messages="$errors->get('current_password')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="password" value="Nouveau mot de passe (8 caractères min.)" />
                    <x-text-input id="password" type="password" name="password" autocomplete="new-password" required class="mt-1 w-full" />
                    <x-input-error :messages="$errors->get('password')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="password_confirmation" value="Confirmer le nouveau mot de passe" />
                    <x-text-input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required class="mt-1 w-full" />
                </div>
                <x-btn>Changer le mot de passe</x-btn>
            </form>
        </x-card>
    </div>
</x-app-layout>
