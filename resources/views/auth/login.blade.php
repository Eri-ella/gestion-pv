<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion · ENEAM Gestion des PV</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen items-center justify-center bg-surface px-4 font-sans text-slate-800 antialiased">
    @php $logo = file_exists(public_path('images/logo-eneam.png')); @endphp
    <div class="w-full max-w-md">
        <div class="mb-6 flex flex-col items-center text-center">
            @if ($logo)
                <img src="{{ asset('images/logo-eneam.png') }}" alt="ENEAM" class="h-16 w-16 object-contain">
            @else
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-600 text-xl font-bold text-white">E</span>
            @endif
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">ENEAM</h1>
            <p class="text-sm text-slate-500">Gestion et recherche des procès-verbaux de délibération</p>
        </div>

        <x-card class="p-6 sm:p-8">
            <h2 class="text-lg font-semibold text-slate-900">Connexion</h2>

            <form method="POST" action="{{ url('/login') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <x-input-label for="email" value="Adresse e-mail" />
                    <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus
                        autocomplete="username" class="mt-1 w-full" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="password" value="Mot de passe" />
                    <x-text-input id="password" type="password" name="password" required
                        autocomplete="current-password" class="mt-1 w-full" />
                    <x-input-error :messages="$errors->get('password')" class="mt-1" />
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 accent-brand-600">
                    Se souvenir de moi
                </label>
                <x-btn class="w-full">Se connecter</x-btn>
            </form>
        </x-card>
    </div>
</body>

</html>
