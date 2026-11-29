<?php

namespace App\Support;

use App\Models\EvenementJournal;
use App\Models\Pv;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Notifications calculées à partir des données existantes (pas de table dédiée).
 * « Lu » = créé avant users.notifications_lues_at.
 */
class Notifications
{
    /** @return Collection<int, array{titre:string, detail:string, url:string, date:\Illuminate\Support\Carbon}> */
    public static function pour(User $user): Collection
    {
        $items = collect();

        if ($user->isRole('administrateur', 'chef_departement')) {
            Pv::visiblePar($user)->where('statut', 'brouillon')->latest('updated_at')->limit(10)->get()
                ->each(fn (Pv $pv) => $items->push([
                    'titre' => 'PV en attente de validation',
                    'detail' => $pv->reference,
                    'url' => route('pvs.show', $pv),
                    'date' => $pv->updated_at,
                ]));
        }

        if ($user->isRole('administrateur', 'agent_scolarite')) {
            Pv::visiblePar($user)->whereNull('fichier_path')->latest('updated_at')->limit(5)->get()
                ->each(fn (Pv $pv) => $items->push([
                    'titre' => 'PV sans scan',
                    'detail' => $pv->reference,
                    'url' => route('pvs.edit', $pv),
                    'date' => $pv->updated_at,
                ]));
        }

        if ($user->isRole('agent_scolarite')) {
            Pv::where('cree_par', $user->id)->whereIn('statut', ['valide', 'archive'])
                ->where('date_validation', '>=', now()->subDays(14))
                ->latest('date_validation')->limit(5)->get()
                ->each(fn (Pv $pv) => $items->push([
                    'titre' => 'PV validé',
                    'detail' => $pv->reference,
                    'url' => route('pvs.show', $pv),
                    'date' => $pv->date_validation,
                ]));
        }

        if ($user->isRole('administrateur')) {
            $titres = [
                'pv.results.imported' => 'Nouvel import de résultats',
                'user.created' => 'Nouveau compte créé',
                'user.disabled' => 'Compte suspendu',
            ];

            EvenementJournal::whereIn('action', array_keys($titres))
                ->where('created_at', '>=', now()->subDays(14))
                ->latest()->limit(10)->get()
                ->each(fn (EvenementJournal $e) => $items->push([
                    'titre' => $titres[$e->action],
                    'detail' => trim(($e->cible ?? '').' '.($e->details ? '— '.$e->details : '')),
                    'url' => route('journal.index', ['action' => $e->action]),
                    'date' => $e->created_at,
                ]));
        }

        return $items->sortByDesc('date')->values()->take(12);
    }

    public static function nonLues(User $user, Collection $items): int
    {
        $lu = $user->notifications_lues_at;

        return $lu ? $items->filter(fn (array $i) => $i['date'] > $lu)->count() : $items->count();
    }
}
