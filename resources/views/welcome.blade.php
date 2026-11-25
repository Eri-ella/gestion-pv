<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Gestion des PV') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <main class="mx-auto flex min-h-screen max-w-5xl flex-col items-center justify-center gap-8 px-4 py-12 text-center">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">ENEAM</p>
            <h1 class="mt-3 text-4xl font-bold tracking-tight sm:text-5xl">Gestion des procès-verbaux</h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-slate-600">
                Consultez et recherchez les procès-verbaux de délibération et les résultats académiques.
            </p>
        </div>

        @auth
            @if (Route::has('dashboard'))
                <x-btn :href="route('dashboard')">Accéder au tableau de bord</x-btn>
            @endif
        @else
            @if (Route::has('login'))
                <x-btn :href="route('login')">Se connecter</x-btn>
            @endif
        @endauth
    </main>
</body>

</html>
