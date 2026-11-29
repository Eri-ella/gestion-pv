<?php

namespace App\Http\Controllers;

use App\Models\AnneeUniversitaire;
use App\Models\Filiere;
use App\Models\Niveau;
use App\Models\Promotion;
use App\Models\Pv;
use App\Models\User;
use App\Services\ResultatImporter;
use App\Support\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import des résultats : formulaire (multi-fichiers) → aperçu avec erreurs → confirmation → rapport.
 */
class ImportController extends Controller
{
    public function __construct(private ResultatImporter $importer) {}

    public function form(Request $request)
    {
        $this->autoriser($request);

        $promotion = $request->integer('promotion_id') ? Promotion::find($request->integer('promotion_id')) : null;
        $courante = AnneeUniversitaire::where('courante', true)->first();

        return view('pvs.import', [
            'annees' => AnneeUniversitaire::orderByDesc('libelle')->get(),
            'filieres' => Filiere::orderBy('libelle')->get(),
            'niveaux' => Niveau::orderBy('ordre')->get(),
            'semestres' => Pv::SEMESTRES,
            'sessions' => Pv::SESSIONS,
            'excelDispo' => ResultatImporter::excelDisponible(),
            'defaut' => [
                'annee_id' => (string) ($promotion?->annee_universitaire_id ?? $courante?->id ?? ''),
                'filiere_id' => (string) ($promotion?->filiere_id ?? ''),
                'niveau_id' => (string) ($promotion?->niveau_id ?? ''),
                'semestre' => in_array($request->input('semestre'), Pv::SEMESTRES, true) ? $request->input('semestre') : 'S1',
                'session' => in_array($request->input('session'), Pv::SESSIONS, true) ? $request->input('session') : 'normale',
            ],
        ]);
    }

    /** Étape 1 : analyse des fichiers, sans rien écrire dans la base. */
    public function apercu(Request $request)
    {
        $this->autoriser($request);

        $request->validate([
            'fichiers' => ['required', 'array', 'min:1', 'max:20'],
            'fichiers.*' => ['file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
            'lignes' => ['required', 'array'],
            'lignes.*.annee_id' => ['required', 'exists:annee_universitaires,id'],
            'lignes.*.filiere_id' => ['required', 'exists:filieres,id'],
            'lignes.*.niveau_id' => ['required', 'exists:niveaux,id'],
            'lignes.*.semestre' => ['required', Rule::in(Pv::SEMESTRES)],
            'lignes.*.session' => ['required', Rule::in(Pv::SESSIONS)],
        ], [
            'fichiers.required' => 'Ajoutez au moins un fichier.',
            'fichiers.*.mimes' => 'Formats acceptés : .xlsx, .xls, .csv.',
            'fichiers.*.max' => 'Un fichier dépasse 10 Mo.',
            'lignes.*.annee_id.required' => 'Choisissez l’année de chaque fichier.',
            'lignes.*.filiere_id.required' => 'Choisissez la filière de chaque fichier.',
            'lignes.*.niveau_id.required' => 'Choisissez le niveau de chaque fichier.',
        ]);

        $token = (string) Str::uuid();
        $items = [];
        $apercus = [];

        foreach ($request->file('fichiers') as $i => $fichier) {
            $cible = $request->input("lignes.$i");
            abort_unless(is_array($cible), 422, 'Chaque fichier doit être associé à une promotion.');

            $ext = strtolower($fichier->getClientOriginalExtension() ?: 'csv');
            $chemin = $fichier->storeAs("imports/$token", "$i.$ext", 'local');
            $item = [
                'nom' => $fichier->getClientOriginalName(),
                'chemin' => $chemin,
                'ext' => $ext,
                'annee_id' => (int) $cible['annee_id'],
                'filiere_id' => (int) $cible['filiere_id'],
                'niveau_id' => (int) $cible['niveau_id'],
                'semestre' => $cible['semestre'],
                'session' => $cible['session'],
            ];
            $items[] = $item;

            $promotion = Promotion::where([
                'annee_universitaire_id' => $item['annee_id'],
                'filiere_id' => $item['filiere_id'],
                'niveau_id' => $item['niveau_id'],
            ])->first();

            $apercu = [
                'nom' => $item['nom'],
                'cible' => $this->libelleCible($item),
                'pv_existe' => $promotion && Pv::where([
                    'promotion_id' => $promotion->id,
                    'semestre' => $item['semestre'],
                    'session' => $item['session'],
                ])->exists(),
                'erreur_fichier' => null,
                'lignes' => [], 'total' => 0, 'valides' => 0, 'rejetees' => 0,
            ];

            try {
                $apercu = array_merge($apercu, $this->importer->analyser(
                    Storage::disk('local')->path($chemin),
                    $ext,
                    $promotion?->id,
                ));
            } catch (RuntimeException $e) {
                $apercu['erreur_fichier'] = $e->getMessage();
            }
            $apercus[] = $apercu;
        }

        session(["import.$token" => $items]);

        return view('pvs.import-apercu', [
            'token' => $token,
            'apercus' => $apercus,
            'importables' => collect($apercus)->sum('valides'),
        ]);
    }

    /** Étape 2 : écriture en base des lignes valides, puis rapport. */
    public function confirmer(Request $request)
    {
        $user = $this->autoriser($request);
        $token = (string) $request->validate(['token' => ['required', 'uuid']])['token'];
        $items = session("import.$token");

        if (! is_array($items)) {
            return redirect()->route('pvs.import')->with('error', 'L’aperçu a expiré : recommencez l’import.');
        }

        $rapport = [];
        foreach ($items as $item) {
            $entree = ['nom' => $item['nom'], 'cible' => $this->libelleCible($item), 'importees' => 0, 'rejets' => [], 'erreur' => null, 'pv' => null];

            try {
                $analyse = null;
                $promotionExistante = Promotion::where([
                    'annee_universitaire_id' => $item['annee_id'],
                    'filiere_id' => $item['filiere_id'],
                    'niveau_id' => $item['niveau_id'],
                ])->first();
                $analyse = $this->importer->analyser(Storage::disk('local')->path($item['chemin']), $item['ext'], $promotionExistante?->id);

                DB::transaction(function () use ($item, $analyse, $user, &$entree) {
                    $promotion = Promotion::firstOrCreate([
                        'annee_universitaire_id' => $item['annee_id'],
                        'filiere_id' => $item['filiere_id'],
                        'niveau_id' => $item['niveau_id'],
                    ]);
                    $pv = Pv::firstOrCreate(
                        ['promotion_id' => $promotion->id, 'semestre' => $item['semestre'], 'session' => $item['session']],
                        ['reference' => $this->nouvelleReference($item), 'cree_par' => $user->id, 'statut' => 'brouillon'],
                    );

                    $verrouille = in_array($pv->statut, ['valide', 'archive'], true);
                    if ($verrouille && ! $user->isRole('administrateur')) {
                        $entree['erreur'] = 'Ce PV est '.$pv->statut.' : seul un administrateur peut y importer des résultats.';

                        return;
                    }

                    [$importees, $rejets] = $this->importer->importer($pv, $promotion, $analyse['lignes']);
                    $entree['importees'] = $importees;
                    $entree['rejets'] = $rejets;
                    $entree['pv'] = $pv->id;

                    Journal::enregistrer(
                        'pv.results.imported',
                        $pv->reference,
                        sprintf('%s : %d importée(s), %d rejetée(s).', $item['nom'], $importees, count($rejets)),
                    );
                    if ($verrouille) {
                        Journal::enregistrer('pv.locked_import_override', $pv->reference, 'Modification administrative d’un PV '.$pv->statut.'.');
                    }
                });
            } catch (RuntimeException $e) {
                $entree['erreur'] = $e->getMessage();
            }

            $rapport[] = $entree;
        }

        Storage::disk('local')->deleteDirectory("imports/$token");
        session()->forget("import.$token");

        $total = collect($rapport)->sum('importees');

        return redirect()->route('pvs.import')
            ->with('success', $total.' résultat(s) importé(s).')
            ->with('import_rapport', $rapport);
    }

    public function annuler(Request $request)
    {
        $this->autoriser($request);
        $token = (string) $request->validate(['token' => ['required', 'uuid']])['token'];

        Storage::disk('local')->deleteDirectory("imports/$token");
        session()->forget("import.$token");

        return redirect()->route('pvs.import');
    }

    /** Modèle de fichier téléchargeable (csv ou xlsx). */
    public function modele(Request $request, string $format): StreamedResponse
    {
        $this->autoriser($request);

        $entetes = ['matricule', 'nom', 'prenoms', 'moyenne', 'credits_valides', 'decision'];
        $exemples = [
            ['2026001', 'AGBO', 'Jean', '12,5', '30', 'admis'],
            ['2026002', 'HOUNKPATIN', 'Marie', '8,75', '18', 'ajourne'],
        ];

        if ($format === 'xlsx') {
            abort_unless(ResultatImporter::excelDisponible(), 404, 'Bibliothèque Excel non installée.');

            return response()->streamDownload(function () use ($entetes, $exemples) {
                $classeur = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
                $classeur->getActiveSheet()->fromArray([$entetes, ...$exemples]);
                (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($classeur))->save('php://output');
            }, 'modele-import-resultats.xlsx');
        }

        abort_unless($format === 'csv', 404);

        return response()->streamDownload(function () use ($entetes, $exemples) {
            $flux = fopen('php://output', 'w');
            fwrite($flux, "\xEF\xBB\xBF"); // BOM : accents corrects dans Excel
            foreach ([$entetes, ...$exemples] as $ligne) {
                fputcsv($flux, $ligne, ';');
            }
            fclose($flux);
        }, 'modele-import-resultats.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function autoriser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isRole('administrateur', 'agent_scolarite'), 403);

        return $user;
    }

    private function libelleCible(array $item): string
    {
        $annee = AnneeUniversitaire::find($item['annee_id']);
        $filiere = Filiere::find($item['filiere_id']);
        $niveau = Niveau::find($item['niveau_id']);

        return sprintf(
            '%s · %s · %s — %s · %s',
            $filiere?->code,
            $niveau?->libelle,
            $annee?->libelle,
            $item['semestre'] === 'annuel' ? 'Annuel' : $item['semestre'],
            ucfirst($item['session']),
        );
    }

    private function nouvelleReference(array $item): string
    {
        $base = sprintf(
            'PV-%s-%s-%s-%s-%s',
            AnneeUniversitaire::find($item['annee_id'])?->libelle,
            Filiere::find($item['filiere_id'])?->code,
            Niveau::find($item['niveau_id'])?->ordre,
            $item['semestre'],
            $item['session'] === 'rattrapage' ? 'R' : 'N',
        );

        $reference = $base;
        for ($i = 2; Pv::where('reference', $reference)->exists(); $i++) {
            $reference = $base.'-'.$i;
        }

        return $reference;
    }
}
