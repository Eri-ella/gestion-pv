<?php

namespace App\Http\Controllers;

use App\Models\Etudiant;
use App\Models\Pv;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Recherche globale (barre du haut) : PV + étudiants. */
class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $q = trim((string) $request->input('q'));
        $pvs = collect();
        $etudiants = collect();
        $totalPvs = $totalEtudiants = 0;

        if ($q !== '') {
            $reqPvs = Pv::visiblePar($user)
                ->with(['promotion.annee', 'promotion.filiere', 'promotion.niveau'])
                ->where(fn (Builder $b) => $b
                    ->where('reference', 'like', "%{$q}%")
                    ->orWhere('president_jury', 'like', "%{$q}%")
                    ->orWhereHas('resultats.etudiant', fn (Builder $e) => $e
                        ->where('matricule', 'like', "%{$q}%")
                        ->orWhere('nom', 'like', "%{$q}%")
                        ->orWhere('prenoms', 'like', "%{$q}%")));
            $totalPvs = (clone $reqPvs)->count();
            $pvs = $reqPvs->latest()->limit(10)->get();

            $reqEtud = Etudiant::query()
                ->whereHas('resultats.pv', fn (Builder $b) => $b->visiblePar($user))
                ->with(['promotion.annee', 'promotion.filiere', 'promotion.niveau'])
                ->where(fn (Builder $b) => $b
                    ->where('matricule', 'like', "%{$q}%")
                    ->orWhere('nom', 'like', "%{$q}%")
                    ->orWhere('prenoms', 'like', "%{$q}%"));
            $totalEtudiants = (clone $reqEtud)->count();
            $etudiants = $reqEtud->orderBy('nom')->limit(10)->get();
        }

        return view('recherche.index', compact('q', 'pvs', 'etudiants', 'totalPvs', 'totalEtudiants'));
    }
}
