<?php

namespace App\Http\Controllers;

use App\Models\AnneeUniversitaire;
use App\Models\Etudiant;
use App\Models\Promotion;
use App\Models\Pv;
use App\Models\Resultat;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $pvs = fn () => Pv::visiblePar($user);
        $courante = AnneeUniversitaire::where('courante', true)->value('id');
        $promotionsCourantes = fn () => Promotion::visiblePar($user)->where('annee_universitaire_id', $courante);

        // PV attendus = une classe = un PV
        $attendus = $promotionsCourantes()->count();
        // Une classe est « numérisée » dès que son PV a un scan.
        $numerises = $promotionsCourantes()
            ->whereHas('pvs', fn (Builder $p) => $p->whereNotNull('fichier_path'))
            ->count();
        $valides = $pvs()->whereIn('statut', ['valide', 'archive'])->count();
        $brouillons = $pvs()->where('statut', 'brouillon')->count();

        $etudiants = Etudiant::whereHas('resultats.pv', fn (Builder $q) => $q->visiblePar($user))->count();
        $promotionsAvecEtudiants = Promotion::visiblePar($user)->whereHas('etudiants')->count();

        // Taux de réussite par filière et par année : admis / étudiants avec décision
        $lignes = Resultat::query()
            ->whereHas('pv', fn (Builder $q) => $q->visiblePar($user))
            ->whereNotNull('resultats.decision')
            ->join('pvs', 'pvs.id', '=', 'resultats.pv_id')
            ->join('promotions', 'promotions.id', '=', 'pvs.promotion_id')
            ->join('filieres', 'filieres.id', '=', 'promotions.filiere_id')
            ->join('annee_universitaires', 'annee_universitaires.id', '=', 'promotions.annee_universitaire_id')
            ->selectRaw("filieres.code as filiere, annee_universitaires.libelle as annee, count(*) as total, sum(case when resultats.decision = 'admis' then 1 else 0 end) as admis")
            ->groupBy('filieres.code', 'annee_universitaires.libelle')
            ->get();

        $decisions = (int) $lignes->sum('total');
        $admis = (int) $lignes->sum('admis');
        $tauxGlobal = $decisions > 0 ? round($admis / $decisions * 100, 1) : null;

        $filieres = $lignes->pluck('filiere')->unique()->sort()->values();
        $annees = $lignes->pluck('annee')->unique()->sort()->values();
        $graphique = [
            'labels' => $filieres->all(),
            'datasets' => $annees->map(fn ($annee) => [
                'label' => $annee,
                'data' => $filieres->map(function ($filiere) use ($lignes, $annee) {
                    $l = $lignes->first(fn ($r) => $r->filiere === $filiere && $r->annee === $annee);

                    return $l && $l->total > 0 ? round($l->admis / $l->total * 100, 1) : null;
                })->all(),
            ])->all(),
        ];

        $donut = [
            'numerises' => $numerises,
            'restants' => max(0, $attendus - $numerises),
        ];

        $sansPvCount = $promotionsCourantes()->whereDoesntHave('pvs')->count();
        $sansPv = $promotionsCourantes()
            ->whereDoesntHave('pvs')
            ->with(['annee', 'filiere', 'niveau'])
            ->join('niveaux', 'niveaux.id', '=', 'promotions.niveau_id')
            ->join('filieres', 'filieres.id', '=', 'promotions.filiere_id')
            ->select('promotions.*')
            ->orderBy('niveaux.ordre')
            ->orderBy('filieres.code')
            ->orderBy('promotions.classe')
            ->limit(6)
            ->get();

        $sansScanCount = $promotionsCourantes()
            ->whereHas('pv', fn (Builder $pv) => $pv->whereNull('fichier_path'))
            ->count();
        $sansScan = $promotionsCourantes()
            ->whereHas('pv', fn (Builder $pv) => $pv->whereNull('fichier_path'))
            ->with(['annee', 'filiere', 'niveau', 'pv'])
            ->join('niveaux', 'niveaux.id', '=', 'promotions.niveau_id')
            ->join('filieres', 'filieres.id', '=', 'promotions.filiere_id')
            ->select('promotions.*')
            ->orderBy('niveaux.ordre')
            ->orderBy('filieres.code')
            ->orderBy('promotions.classe')
            ->limit(6)
            ->get();

        $recents = $pvs()->with(['promotion.annee', 'promotion.filiere', 'promotion.niveau'])
            ->withCount('resultats')
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard', compact(
            'attendus', 'numerises', 'valides', 'brouillons', 'etudiants', 'promotionsAvecEtudiants',
            'decisions', 'admis', 'tauxGlobal', 'graphique', 'donut',
            'sansPv', 'sansPvCount', 'sansScan', 'sansScanCount', 'recents',
        ));
    }
}
