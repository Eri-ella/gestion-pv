<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Gestion-PV') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.theme')
</head>

<body x-data="{ open: false }">
    <div class="flex min-h-screen">

        @include('layouts.sidebar')

        {{-- Fond sombre mobile --}}
        <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-black/40 md:hidden"></div>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between gap-3 border-b bg-white px-4 py-3.5 md:px-10"
                style="border-color: var(--line)">
                <div class="flex items-center gap-3">
                    <button @click="open = true" class="rounded p-1 text-slate-600 md:hidden" aria-label="Menu">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-xl font-semibold">{{ $header ?? '' }}</h1>
                </div>

                <div class="flex items-center gap-3 text-sm">
                    {{-- Recherche : renvoie vers la recherche multicritère des PV (paramètre q) --}}
                    @if (\Illuminate\Support\Facades\Route::has('pvs.index'))
                        <form method="GET" action="{{ route('pvs.index') }}" class="hidden md:block">
                            <input type="search" name="q" value="{{ request()->routeIs('pvs.index') ? request('q') : '' }}"
                                placeholder="Nom ou matricule d'un étudiant…" class="w-64 text-sm">
                        </form>
                    @endif

                    {{-- Notifications (notifications Laravel stockées en base) --}}
                    @php
                        $notifs = \Illuminate\Support\Facades\Schema::hasTable('notifications')
                            ? auth()->user()->unreadNotifications()->latest()->take(5)->get()
                            : collect();
                    @endphp
                    <div x-data="{ o: false }" class="relative">
                        <button @click="o = !o" @click.outside="o = false"
                            class="relative rounded-lg p-2 text-slate-600 transition hover:bg-slate-100"
                            aria-label="Notifications">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path
                                    d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0" />
                            </svg>
                            @if ($notifs->count())
                                <span class="absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full"
                                    style="background: var(--gold)"></span>
                            @endif
                        </button>
                        <div x-show="o" x-cloak
                            class="absolute right-0 z-50 mt-2 w-80 rounded-xl border bg-white shadow-lg"
                            style="border-color: var(--line)">
                            <div class="flex items-center justify-between border-b px-4 py-3"
                                style="border-color: var(--line)">
                                <span class="font-semibold">Notifications</span>
                                @if ($notifs->count() && \Illuminate\Support\Facades\Route::has('notifications.lire'))
                                    <form method="POST" action="{{ route('notifications.lire') }}">
                                        @csrf
                                        <button class="text-xs text-indigo-600 hover:underline">Tout marquer comme
                                            lu</button>
                                    </form>
                                @endif
                            </div>
                            <ul class="max-h-72 divide-y overflow-y-auto" style="--tw-divide-opacity: 1">
                                @forelse ($notifs as $n)
                                    <li class="px-4 py-3 text-sm">
                                        {{ $n->data['message'] ?? 'Nouvelle notification' }}
                                        <span class="block text-xs"
                                            style="color: var(--muted)">{{ $n->created_at->diffForHumans() }}</span>
                                    </li>
                                @empty
                                    <li class="px-4 py-6 text-center text-sm" style="color: var(--muted)">Aucune
                                        notification.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>

                    {{-- Nom de l'utilisateur (cliquable si la page de profil existe) --}}
                    @php $profilUrl = \Illuminate\Support\Facades\Route::has('profile.edit') ? route('profile.edit') : null; @endphp
                    <a @if ($profilUrl) href="{{ $profilUrl }}" @endif
                        class="hidden pl-1 text-right sm:block {{ $profilUrl ? 'hover:opacity-80' : 'cursor-default' }}">
                        <span class="block font-semibold leading-tight">{{ auth()->user()->name }}</span>
                        <span class="block text-xs capitalize"
                            style="color: var(--muted)">{{ str_replace('_', ' ', auth()->user()->role?->libelle) }}</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-lg border px-3.5 py-1.5 font-medium transition hover:bg-slate-50"
                            style="border-color: var(--line); color: var(--ink)">Déconnexion</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 md:px-10 md:py-8">
                <div class="mx-auto w-full max-w-6xl">
                    <x-flash />
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>

</html>