<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Session expirée · ENEAM Gestion des PV</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen items-center justify-center bg-surface px-4 font-sans text-slate-800 antialiased">
    <div class="w-full max-w-md rounded-xl border border-line bg-white p-8 text-center">
        <p class="text-5xl font-bold text-brand-600">419</p>
        <h1 class="mt-3 text-xl font-semibold text-slate-900">Session expirée</h1>
        <p class="mt-2 text-sm text-slate-500">Votre session a expiré. Rechargez la page et réessayez.</p>
        <div class="mt-6 flex justify-center gap-2">
            <a href="{{ url('/dashboard') }}" class="inline-flex items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Retour à l’accueil</a>
            <a href="javascript:history.back()" class="inline-flex items-center rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Page précédente</a>
        </div>
    </div>
</body>

</html>
