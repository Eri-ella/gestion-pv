@php
    $u = auth()->user();
    $tous = ['administrateur', 'agent_scolarite', 'direction', 'enseignant'];
    $menu = [
        ['Tableau de bord', 'dashboard', 'dashboard', $tous],
        ['Procès-verbaux', 'pvs.index', 'pvs.*', $tous],
        ['Étudiants', 'etudiants.index', 'etudiants.*', $tous],
        ['Référentiels', 'referentiels.index', 'referentiels.*', ['administrateur']],
        ['Journal', 'journal.index', 'journal.*', ['administrateur', 'direction']],
        ['Utilisateurs', 'utilisateurs.index', 'utilisateurs.*', ['administrateur']],
        ['Mon profil', 'profile.edit', 'profile.*', $tous],
    ];
@endphp

<aside :class="open ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-40 w-64 transform transition md:static md:translate-x-0"
    style="background: var(--forest-deep)">
    <div class="px-6 pb-6 pt-7">
        <p class="text-2xl font-semibold tracking-tight text-white">Gestion-PV</p>
        <p class="mt-1 text-[13px] leading-snug" style="color: #8fa89e">Procès-verbaux de délibération, ENEAM</p>
    </div>
    <nav class="border-t py-3" style="border-color: rgba(255,255,255,.08)">
        @foreach ($menu as [$label, $route, $actif, $roles])
            @if (\Illuminate\Support\Facades\Route::has($route) && $u->isRole(...$roles))
                <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs($actif) ? 'is-active' : '' }}">
                    {{ $label }}
                </a>
            @endif
        @endforeach
    </nav>
</aside>