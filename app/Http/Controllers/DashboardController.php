<?php

namespace App\Http\Controllers;

use App\Models\AnneeUniversitaire;
use App\Models\Etudiant;
use App\Models\Promotion;
use App\Models\Pv;
use App\Models\User;
use App\Services\StatistiquesReussite;
use App\Support\Journal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DashboardController extends Controller
{
    public function __invoke(Request $request, StatistiquesReussite $statistiques)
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

        $lignes = $statistiques->parFiliereEtAnnee($user);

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

    public function exporterStatistiques(Request $request, StatistiquesReussite $statistiques)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_unless($user->isRole('administrateur', 'chef_departement'), 403);

        $lignes = $statistiques->parFiliereEtAnnee($user);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Réussite');
        $sheet->fromArray([['Année', 'Filière', 'Décisions', 'Admis', 'Taux de réussite']], null, 'A1');

        foreach ($lignes->values() as $index => $ligne) {
            $taux = $ligne->total > 0 ? round($ligne->admis / $ligne->total * 100, 1) : 0;
            $sheet->fromArray([
                [$ligne->annee, $ligne->filiere, (int) $ligne->total, (int) $ligne->admis, $taux],
            ], null, 'A'.($index + 2));
        }

        $sheet->getStyle('A1:E1')->getFont()->setBold(true);
        Journal::enregistrer('pv.exporte', 'liste', 'Export des statistiques en Excel.');

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            'statistiques-'.now()->format('Y-m-d').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }
}
