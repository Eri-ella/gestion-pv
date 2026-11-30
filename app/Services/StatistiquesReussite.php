<?php

namespace App\Services;

use App\Models\Resultat;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class StatistiquesReussite
{
    public function parFiliereEtAnnee(User $user): Collection
    {
        return Resultat::query()
            ->whereHas('pv', fn (Builder $query) => $query->visiblePar($user))
            ->whereNotNull('resultats.decision')
            ->join('pvs', 'pvs.id', '=', 'resultats.pv_id')
            ->join('promotions', 'promotions.id', '=', 'pvs.promotion_id')
            ->join('filieres', 'filieres.id', '=', 'promotions.filiere_id')
            ->join('annee_universitaires', 'annee_universitaires.id', '=', 'promotions.annee_universitaire_id')
            ->selectRaw("filieres.code as filiere, annee_universitaires.libelle as annee, count(*) as total, sum(case when resultats.decision = 'admis' then 1 else 0 end) as admis")
            ->groupBy('filieres.code', 'annee_universitaires.libelle')
            ->get();
    }
}
