<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Connexion · {{ config('app.name', 'Gestion des PV') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <main class="flex min-h-screen items-center justify-center p-4">
        <section class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <header class="mb-6 text-center">
                <p class="text-lg font-bold text-indigo-700">ENEAM</p>
                <h1 class="mt-2 text-2xl font-semibold">Gestion des PV</h1>
                <p class="mt-1 text-sm text-slate-500">Connectez-vous à votre compte</p>
            </header>

            @if (session('status'))
                <p class="mb-4 rounded-md bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </p>
            @endif

            <x-input-error :messages="$errors->get('email')" class="mb-4" />

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <div>
                    <x-input-label for="email" value="Adresse e-mail" />
                    <x-text-input id="email" name="email" type="email" :value="old('email')"
                        class="mt-1 w-full" required autofocus autocomplete="username" />
                </div>

                <div>
                    <x-input-label for="password" value="Mot de passe" />
                    <x-text-input id="password" name="password" type="password"
                        class="mt-1 w-full" required autocomplete="current-password" />
                </div>

                <label for="remember" class="flex items-center gap-2 text-sm text-slate-600">
                    <input id="remember" name="remember" type="checkbox"
                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Se souvenir de moi
                </label>

                <x-btn class="w-full justify-center">Se connecter</x-btn>
            </form>
        </section>
    </main>
</body>

</html>
