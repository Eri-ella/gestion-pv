@php
    $u = auth()->user();
    $logo = file_exists(public_path('images/logo-eneam.png'));
    $initiales = mb_strtoupper(collect(preg_split('/\s+/', trim($u->name)))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode(''));
    $notifs = \App\Support\Notifications::pour($u);
    $nonLues = \App\Support\Notifications::nonLues($u, $notifs);

    $principal = [
        ['Dashboard', 'dashboard', 'dashboard', 'home', ['administrateur', 'agent_scolarite', 'chef_departement', 'enseignant']],
        ['Procès-verbaux', 'pvs.index', 'pvs.index|pvs.show|pvs.create|pvs.edit', 'file', ['administrateur', 'agent_scolarite', 'chef_departement', 'enseignant']],
        ['Importer des résultats', 'pvs.import', 'pvs.import|pvs.import.*', 'upload', ['administrateur', 'agent_scolarite']],
        ['Étudiants', 'etudiants.index', 'etudiants.*', 'users', ['administrateur', 'agent_scolarite', 'chef_departement', 'enseignant']],
    ];
    $admin = [
        ['Référentiels', 'referentiels.index', 'referentiels.*', 'book', ['administrateur']],
        ['Utilisateurs', 'utilisateurs.index', 'utilisateurs.*', 'user', ['administrateur']],
        ['Journal', 'journal.index', 'journal.*', 'clock', ['administrateur']],
    ];
@endphp
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'ENEAM' }} · Gestion des PV</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-surface font-sans text-slate-800 antialiased" x-data="{ sidebar: false }">

    {{-- Fond sombre mobile --}}
    <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-30 bg-black/40 md:hidden"></div>

    {{-- ───────── Menu latéral (blanc) ───────── --}}
    <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-40 flex w-60 -translate-x-full flex-col border-r border-line bg-white transition-transform md:translate-x-0">
        <div class="flex h-16 items-center gap-3 px-5">
            @if ($logo)
                <img src="{{ asset('images/logo-eneam.png') }}" alt="ENEAM" class="h-9 w-9 object-contain">
            @else
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">E</span>
            @endif
            <span class="text-lg font-bold tracking-tight text-slate-900">ENEAM</span>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-3">
            @foreach ($principal as [$label, $route, $actif, $icon, $roles])
                @if ($u->isRole(...$roles))
                    <a href="{{ route($route) }}"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs(...explode('|', $actif)) ? 'bg-brand-50 text-brand-600' : 'text-slate-700 hover:bg-slate-50' }}">
                        <x-icon :name="$icon" />
                        {{ $label }}
                    </a>
                @endif
            @endforeach

            @if ($u->isRole('administrateur'))
                <p class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wider text-slate-400">Administration</p>
                @foreach ($admin as [$label, $route, $actif, $icon, $roles])
                    @if ($u->isRole(...$roles))
                        <a href="{{ route($route) }}"
                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs(...explode('|', $actif)) ? 'bg-brand-50 text-brand-600' : 'text-slate-700 hover:bg-slate-50' }}">
                            <x-icon :name="$icon" />
                            {{ $label }}
                        </a>
                    @endif
                @endforeach
            @endif
        </nav>

        <div class="border-t border-line p-3">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    <x-icon name="logout" /> Déconnexion
                </button>
            </form>
        </div>
    </aside>

    <div class="md:pl-60">
        {{-- ───────── Barre du haut ───────── --}}
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line bg-white px-4 md:px-8">
            <button type="button" @click="sidebar = true" class="rounded-lg p-2 text-slate-600 hover:bg-slate-50 md:hidden"
                aria-label="Ouvrir le menu">
                <x-icon name="menu" class="h-6 w-6" />
            </button>

            <form method="GET" action="{{ route('recherche') }}" class="relative w-full max-w-md">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input id="global-search" type="search" name="q" value="{{ request()->routeIs('recherche') ? request('q') : '' }}"
                    placeholder="Rechercher un PV, un étudiant, un matricule…"
                    class="w-full rounded-lg border border-line bg-surface py-2 pl-9 pr-16 text-sm placeholder:text-slate-400 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                <kbd class="pointer-events-none absolute right-2 top-1/2 hidden -translate-y-1/2 rounded border border-line bg-white px-1.5 py-0.5 font-mono text-[10px] text-slate-500 sm:block">ctrl K</kbd>
            </form>

            <div class="ml-auto flex items-center gap-3">
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open"
                        class="relative rounded-lg border border-line bg-white p-2 text-slate-600 hover:bg-slate-50" aria-label="Notifications">
                        <x-icon name="bell" />
                        @if ($nonLues > 0)
                            <span class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent px-1 text-[11px] font-semibold text-slate-900">{{ $nonLues }}</span>
                        @endif
                    </button>
                    <div x-show="open" x-cloak x-transition
                        class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] rounded-lg border border-line bg-white shadow-lg">
                        <div class="flex items-center justify-between border-b border-line px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">Notifications</p>
                            @if ($nonLues > 0)
                                <form method="POST" action="{{ route('notifications.lues') }}">
                                    @csrf
                                    <button class="text-xs font-medium text-brand-600 hover:underline">Marquer comme lu</button>
                                </form>
                            @endif
                        </div>
                        <ul class="max-h-80 divide-y divide-line overflow-y-auto">
                            @forelse ($notifs as $n)
                                @php $nouvelle = ! $u->notifications_lues_at || $n['date'] > $u->notifications_lues_at; @endphp
                                <li>
                                    <a href="{{ $n['url'] }}" class="block px-4 py-3 hover:bg-slate-50">
                                        <p class="flex items-center gap-2 text-sm font-medium text-slate-900">
                                            @if ($nouvelle)<span class="h-2 w-2 shrink-0 rounded-full bg-brand-600"></span>@endif
                                            {{ $n['titre'] }}
                                        </p>
                                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $n['detail'] }}</p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">{{ $n['date']->diffForHumans() }}</p>
                                    </a>
                                </li>
                            @empty
                                <li class="px-4 py-8 text-center text-sm text-slate-500">Aucune notification.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open" class="flex items-center gap-3 rounded-lg p-1 hover:bg-slate-50">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white">{{ $initiales }}</span>
                        <span class="hidden text-left leading-tight sm:block">
                            <span class="block text-sm font-semibold text-slate-900">{{ $u->name }}</span>
                            <span class="block text-xs capitalize text-slate-500">{{ str_replace('_', ' ', $u->role?->libelle) }}</span>
                        </span>
                        <x-icon name="chevron" class="hidden h-4 w-4 text-slate-400 sm:block" />
                    </button>
                    <div x-show="open" x-cloak x-transition
                        class="absolute right-0 mt-2 w-48 rounded-lg border border-line bg-white p-1 shadow-lg">
                        <a href="{{ route('profil.edit') }}"
                            class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                            <x-icon name="user" class="h-4 w-4" /> Mon profil
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <x-icon name="logout" class="h-4 w-4" /> Déconnexion
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="px-4 py-6 md:px-8">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</body>

</html>
