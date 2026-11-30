<?php

namespace App\Http\Controllers;

use App\Models\AnneeUniversitaire;
use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Niveau;
use App\Models\Promotion;
use App\Models\Pv;
use App\Models\Resultat;
use App\Models\User;
use App\Services\OcrResultatParser;
use App\Services\OcrService;
use App\Services\ResultatImporter;
use App\Support\Journal;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\HeaderUtils;

class PvController extends Controller
{
    private const PV_RELATIONS = [
        'promotion.annee',
        'promotion.filiere',
        'promotion.niveau',
        'membres',
        'resultats.etudiant',
        'validateur',
    ];

    public function index(Request $request)
    {
        $user = $this->authenticatedUser($request);
        $anneeId = $request->has('annee_id')
            ? $request->input('annee_id')
            : AnneeUniversitaire::where('courante', true)->value('id');
        $pvs = $this->pvsFiltres($request, $user)
            ->with(self::PV_RELATIONS)
            ->paginate(15)
            ->withQueryString();

        return view('pvs.index', [
            'pvs' => $pvs,
            'anneeId' => $anneeId,
            'classes' => Promotion::whereHas('pvs', fn (Builder $query) => $query->visiblePar($user))
                ->distinct()
                ->orderBy('classe')
                ->pluck('classe'),
            'annees' => AnneeUniversitaire::whereHas(
                'promotions.pvs',
                fn (Builder $query) => $query->visiblePar($user),
            )->orderBy('libelle')->get(),
            'filieres' => Filiere::whereHas(
                'promotions.pvs',
                fn (Builder $query) => $query->visiblePar($user),
            )->orderBy('libelle')->get(),
            'niveaux' => Niveau::whereHas(
                'promotions.pvs',
                fn (Builder $query) => $query->visiblePar($user),
            )->orderBy('ordre')->get(),
        ]);
    }

    public function exporterListe(Request $request, string $format)
    {
        abort_unless($format === 'xlsx', 404);
        $user = $this->authenticatedUser($request);
        $pvs = $this->pvsFiltres($request, $user)
            ->with(['promotion.annee', 'promotion.filiere', 'promotion.niveau'])
            ->withCount('resultats')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('PV');
        $sheet->fromArray([[
            'Année',
            'Niveau',
            'Filière',
            'Classe',
            'Référence',
            'Statut',
            'Date de délibération',
            'Nombre de résultats',
            'Scan',
        ]], null, 'A1');

        foreach ($pvs->values() as $index => $pv) {
            $sheet->fromArray([[
                $pv->promotion->annee->libelle,
                $pv->promotion->niveau->libelle,
                $pv->promotion->filiere->code,
                $pv->promotion->classe,
                $pv->reference,
                match ($pv->statut) {
                    'brouillon' => 'Brouillon',
                    'valide' => 'Validé',
                    'archive' => 'Archivé',
                    default => $pv->statut,
                },
                $pv->date_deliberation?->format('d/m/Y'),
                $pv->resultats_count,
                $pv->fichier_path ? 'Oui' : 'Non',
            ]], null, 'A'.($index + 2));
        }

        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        Journal::enregistrer('pv.exporte', 'liste', 'Export de la liste des PV en Excel.');

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            'pv-'.now()->format('Y-m-d').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function exporterResultats(Request $request, string $pv, string $format)
    {
        abort_unless(in_array($format, ['xlsx', 'pdf'], true), 404);
        $user = $this->authenticatedUser($request);
        $pv = $this->visiblePv($user, $pv);
        $resultats = $pv->resultats
            ->sortBy(fn (Resultat $resultat) => $resultat->etudiant->nom.' '.$resultat->etudiant->prenoms)
            ->values();
        $decisions = $resultats->whereNotNull('decision');
        $comptes = [
            'effectif' => $resultats->count(),
            'admis' => $decisions->where('decision', 'admis')->count(),
            'ajournes' => $decisions->where('decision', 'ajourne')->count(),
            'rattrapage' => $decisions->where('decision', 'rattrapage')->count(),
            'taux' => $decisions->count() > 0
                ? round($decisions->where('decision', 'admis')->count() / $decisions->count() * 100, 1)
                : null,
        ];

        if ($format === 'pdf') {
            $viewData = compact('pv', 'resultats', 'comptes');
            $filename = 'pv-resultats-'.$pv->getKey().'.pdf';
            Journal::enregistrer('pv.exporte', $pv->reference, 'Export PDF des résultats du PV.');

            return Pdf::loadView('pvs.export-pdf', $viewData)
                ->setPaper('a4', 'landscape')
                ->download($filename);
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Résultats');
        $ligneMetadata = 1;
        if ($pv->statut === 'brouillon') {
            $sheet->setCellValue('A1', 'BROUILLON');
            $sheet->getStyle('A1')->getFont()->setBold(true)->getColor()->setRGB('C00000');
            $ligneMetadata = 3;
        }

        $sheet->fromArray([
            ['Référence', $pv->reference],
            ['Année', $pv->promotion->annee->libelle],
            ['Niveau', $pv->promotion->niveau->libelle],
            ['Filière', $pv->promotion->filiere->code.' — '.$pv->promotion->filiere->libelle],
            ['Classe', $pv->promotion->classe],
            ['Statut', $pv->statut === 'brouillon' ? 'Brouillon' : ucfirst($pv->statut)],
            ['Date de délibération', $pv->date_deliberation?->format('d/m/Y') ?? '—'],
            ['Président du jury', $pv->president_jury ?? '—'],
        ], null, 'A'.$ligneMetadata);

        $ligneEntete = $ligneMetadata + 9;
        $sheet->fromArray([[
            'Matricule',
            'Nom',
            'Prénoms',
            'Moyenne',
            'Crédits validés',
            'Décision',
        ]], null, 'A'.$ligneEntete);
        $sheet->getStyle('A'.$ligneEntete.':F'.$ligneEntete)->getFont()->setBold(true);

        foreach ($resultats as $index => $resultat) {
            $ligne = $ligneEntete + $index + 1;
            $sheet->setCellValueExplicit('A'.$ligne, (string) $resultat->etudiant->matricule, DataType::TYPE_STRING);
            $sheet->fromArray([[
                $resultat->etudiant->nom,
                $resultat->etudiant->prenoms,
                $resultat->moyenne,
                $resultat->credits_valides,
                match ($resultat->decision) {
                    'admis' => 'Admis',
                    'ajourne' => 'Ajourné',
                    'rattrapage' => 'Rattrapage',
                    default => '—',
                },
            ]], null, 'B'.$ligne);
        }

        $ligneResume = $ligneEntete + $resultats->count() + 2;
        $sheet->fromArray([
            ['Effectif', $comptes['effectif']],
            ['Admis', $comptes['admis']],
            ['Ajournés', $comptes['ajournes']],
            ['Rattrapage', $comptes['rattrapage']],
            ['Taux de réussite', $comptes['taux'] !== null ? $comptes['taux'].' %' : '—'],
        ], null, 'A'.$ligneResume);

        Journal::enregistrer('pv.exporte', $pv->reference, 'Export Excel des résultats du PV.');

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            'pv-resultats-'.$pv->getKey().'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    private function pvsFiltres(Request $request, User $user): Builder
    {
        $anneeId = $request->has('annee_id')
            ? $request->input('annee_id')
            : AnneeUniversitaire::where('courante', true)->value('id');

        return Pv::visiblePar($user)
            ->when($anneeId, fn (Builder $query, $id) => $query->whereHas(
                'promotion',
                fn (Builder $promotions) => $promotions->where('annee_universitaire_id', $id),
            ))
            ->when($request->input('filiere_id'), fn (Builder $query, $id) => $query->whereHas(
                'promotion',
                fn (Builder $promotions) => $promotions->where('filiere_id', $id),
            ))
            ->when($request->input('niveau_id'), fn (Builder $query, $id) => $query->whereHas(
                'promotion',
                fn (Builder $promotions) => $promotions->where('niveau_id', $id),
            ))
            ->when($request->input('classe'), fn (Builder $query, $value) => $query->whereHas(
                'promotion',
                fn (Builder $promotions) => $promotions->where('classe', $value),
            ))
            ->when($request->input('statut'), fn (Builder $query, $value) => $query->where('statut', $value))
            ->when($request->input('decision'), fn (Builder $query, $value) => $query->whereHas(
                'resultats',
                fn (Builder $resultats) => $resultats->where('decision', $value),
            ))
            ->when($request->input('q'), fn (Builder $query, $value) => $query->where(
                fn (Builder $q) => $q
                    ->where('reference', 'like', "%{$value}%")
                    ->orWhere('president_jury', 'like', "%{$value}%")
                    ->orWhereHas('resultats.etudiant', fn (Builder $e) => $e
                        ->where('matricule', 'like', "%{$value}%")
                        ->orWhere('nom', 'like', "%{$value}%")
                        ->orWhere('prenoms', 'like', "%{$value}%")),
            ))
            ->select('pvs.*')
            ->join('promotions', 'promotions.id', '=', 'pvs.promotion_id')
            ->join('annee_universitaires', 'annee_universitaires.id', '=', 'promotions.annee_universitaire_id')
            ->join('niveaux', 'niveaux.id', '=', 'promotions.niveau_id')
            ->join('filieres', 'filieres.id', '=', 'promotions.filiere_id')
            ->orderByDesc('annee_universitaires.libelle')
            ->orderBy('niveaux.ordre')
            ->orderBy('filieres.code')
            ->orderBy('promotions.classe');
    }

    public function manquants(Request $request)
    {
        $user = $this->authenticatedUser($request);
        $anneeId = $request->has('annee_id')
            ? $request->input('annee_id')
            : AnneeUniversitaire::where('courante', true)->value('id');

        $classesSansPv = Promotion::visiblePar($user)
            ->where('annee_universitaire_id', $anneeId)
            ->whereDoesntHave('pvs')
            ->with(['annee', 'filiere', 'niveau'])
            ->join('niveaux', 'niveaux.id', '=', 'promotions.niveau_id')
            ->join('filieres', 'filieres.id', '=', 'promotions.filiere_id')
            ->select('promotions.*')
            ->orderBy('niveaux.ordre')
            ->orderBy('filieres.code')
            ->orderBy('promotions.classe')
            ->get();

        $pvsSansScan = Promotion::visiblePar($user)
            ->where('annee_universitaire_id', $anneeId)
            ->whereHas('pv', fn (Builder $pv) => $pv->whereNull('fichier_path'))
            ->with(['annee', 'filiere', 'niveau', 'pv'])
            ->join('niveaux', 'niveaux.id', '=', 'promotions.niveau_id')
            ->join('filieres', 'filieres.id', '=', 'promotions.filiere_id')
            ->select('promotions.*')
            ->orderBy('niveaux.ordre')
            ->orderBy('filieres.code')
            ->orderBy('promotions.classe')
            ->get();

        return view('pvs.manquants', [
            'anneeId' => $anneeId,
            'annees' => AnneeUniversitaire::orderByDesc('libelle')->get(),
            'classesSansPv' => $classesSansPv,
            'pvsSansScan' => $pvsSansScan,
        ]);
    }

    public function create(Request $request)
    {
        $this->authorizeRole($this->authenticatedUser($request), 'administrateur', 'agent_scolarite');

        return view('pvs.create', [
            'promotions' => $this->promotionsDisponibles($user = $this->authenticatedUser($request)),
            'promotionId' => $request->integer('promotion_id') ?: null,
        ]);
    }

    public function store(Request $request)
    {
        $user = $this->authenticatedUser($request);
        $this->authorizeRole($user, 'administrateur', 'agent_scolarite');

        $this->nettoyerMembres($request);
        $data = $request->validate([
            'promotion_id' => $this->reglePromotion($request),
            'date_deliberation' => ['nullable', 'date'],
            'president_jury' => ['nullable', 'string', 'max:255'],
            'fichier' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            ...$this->reglesMembres(),
        ], $this->messagesPv());

        $membres = $data['membres'] ?? [];
        $data['reference'] = Promotion::findOrFail($data['promotion_id'])->referencePv();
        $data['president_jury'] = $this->presidentDe($membres) ?? ($data['president_jury'] ?? null);
        $data['fichier_path'] = $this->storePrivateFile($request);
        unset($data['fichier'], $data['membres']);
        $data['cree_par'] = $user->id;
        $data['statut'] = 'brouillon';

        $pv = DB::transaction(function () use ($data, $membres) {
            $pv = Pv::create($data);
            $this->syncMembres($pv, $membres);

            return $pv;
        });
        Journal::enregistrer('pv.created', $pv->reference, $request->method().' '.$request->path());

        return redirect()->route('pvs.show', $pv)->with('success', 'PV créé avec succès.');
    }

    public function show(Request $request, string $id, OcrService $ocrService)
    {
        $user = $this->authenticatedUser($request);
        $pv = $this->visiblePv($user, $id);
        $peutLireOcr = $user->isRole('administrateur')
            || ($user->isRole('agent_scolarite') && $pv->statut === 'brouillon');
        Journal::enregistrer('pv.consulte', $pv->reference, 'Consultation de la fiche du PV.');

        return view('pvs.show', [
            'pv' => $pv,
            'ocrDisponible' => $peutLireOcr && $pv->fichier_path !== null && $ocrService->disponible(),
        ]);
    }

    public function ocr(
        Request $request,
        string $pv,
        OcrService $ocrService,
        OcrResultatParser $parser,
    ) {
        $user = $this->authenticatedUser($request);
        $this->authorizeRole($user, 'administrateur', 'agent_scolarite');
        $pv = $this->visiblePv($user, $pv);
        $this->ensureEditable($pv, $user);
        abort_unless(
            $pv->fichier_path && Storage::disk('local')->exists($pv->fichier_path),
            404,
            'Le scan de ce PV est introuvable.',
        );
        abort_unless($ocrService->disponible(), 404, 'La lecture OCR n’est pas disponible.');
        Journal::enregistrer('pv.ocr.read', $pv->reference, 'Lecture OCR du scan du PV.');

        try {
            $texte = $ocrService->lire(Storage::disk('local')->path($pv->fichier_path));
        } catch (\RuntimeException $exception) {
            return redirect()->route('pvs.show', $pv)->with('error', $exception->getMessage());
        }

        return view('pvs.ocr-apercu', [
            'pv' => $pv,
            'lignes' => $parser->lignes($texte),
            'texte' => $texte,
        ]);
    }

    public function confirmerOcr(Request $request, string $pv, OcrService $ocrService, ResultatImporter $importer)
    {
        $user = $this->authenticatedUser($request);
        $this->authorizeRole($user, 'administrateur', 'agent_scolarite');
        $pv = $this->visiblePv($user, $pv);
        $lockedOverride = $this->ensureEditable($pv, $user);
        abort_unless(
            $pv->fichier_path && Storage::disk('local')->exists($pv->fichier_path),
            404,
            'Le scan de ce PV est introuvable.',
        );
        abort_unless($ocrService->disponible(), 404, 'La lecture OCR n’est pas disponible.');

        $validator = Validator::make($request->all(), [
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.ligne' => ['required', 'integer', 'min:1', 'max:100000'],
            'lignes.*.matricule' => ['nullable', 'string', 'max:255'],
            'lignes.*.nom' => ['nullable', 'string', 'max:255'],
            'lignes.*.prenoms' => ['nullable', 'string', 'max:255'],
            'lignes.*.moyenne' => ['nullable', 'string', 'max:20'],
            'lignes.*.credits_valides' => ['nullable', 'string', 'max:20'],
            'lignes.*.decision' => ['nullable', 'string', 'max:32'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('pvs.show', $pv)->withErrors($validator);
        }

        $data = $validator->validated();
        $cheminTemporaire = tempnam(sys_get_temp_dir(), 'gestion-pv-ocr-');
        if ($cheminTemporaire === false) {
            throw new \RuntimeException('Impossible de préparer la validation des résultats OCR.');
        }

        try {
            $flux = fopen($cheminTemporaire, 'wb');
            if ($flux === false) {
                throw new \RuntimeException('Impossible de préparer la validation des résultats OCR.');
            }

            $numerosLignes = [];
            try {
                if (fputcsv($flux, ['matricule', 'nom', 'prenoms', 'moyenne', 'credits_valides', 'decision'], ';', '"', '\\') === false) {
                    throw new \RuntimeException('Impossible de préparer la validation des résultats OCR.');
                }
                foreach ($data['lignes'] as $ligne) {
                    $valeurs = [
                        trim((string) ($ligne['matricule'] ?? '')),
                        trim((string) ($ligne['nom'] ?? '')),
                        trim((string) ($ligne['prenoms'] ?? '')),
                        trim((string) ($ligne['moyenne'] ?? '')),
                        trim((string) ($ligne['credits_valides'] ?? '')),
                        trim((string) ($ligne['decision'] ?? '')),
                    ];
                    if (implode('', $valeurs) === '') {
                        continue;
                    }

                    if (fputcsv($flux, $valeurs, ';', '"', '\\') === false) {
                        throw new \RuntimeException('Impossible de préparer la validation des résultats OCR.');
                    }
                    $numerosLignes[] = (int) $ligne['ligne'];
                }
            } finally {
                fclose($flux);
            }

            if ($numerosLignes === []) {
                return redirect()->route('pvs.show', $pv)
                    ->withErrors(['lignes' => 'Indiquez au moins une ligne de résultat.']);
            }

            $analyse = $importer->analyser($cheminTemporaire, 'csv', $pv->promotion_id);
            foreach ($analyse['lignes'] as $index => &$ligne) {
                $ligne['ligne'] = $numerosLignes[$index];
            }
            unset($ligne);

            [$importees, $rejets] = DB::transaction(function () use ($importer, $pv, $analyse, $lockedOverride) {
                $resultatImport = $importer->importer($pv, $pv->promotion, $analyse['lignes']);
                Journal::enregistrer(
                    'pv.results.ocr_imported',
                    $pv->reference,
                    sprintf('%d importée(s), %d rejetée(s) après lecture OCR.', $resultatImport[0], count($resultatImport[1])),
                );
                if ($lockedOverride) {
                    Journal::enregistrer(
                        'pv.locked_import_override',
                        $pv->reference,
                        'Modification administrative d’un PV '.$pv->statut.' via OCR.',
                    );
                }

                return $resultatImport;
            });
        } finally {
            if (is_file($cheminTemporaire)) {
                unlink($cheminTemporaire);
            }
        }

        return redirect()->route('pvs.show', $pv)
            ->with('success', $importees.' résultat(s) importé(s) par OCR.')
            ->with('import_errors', $rejets);
    }

    public function edit(Request $request, string $id)
    {
        $user = $this->authenticatedUser($request);
        $this->authorizeRole($user, 'administrateur', 'agent_scolarite');
        $pv = $this->visiblePv($user, $id);
        $this->ensureEditable($pv, $user);

        return view('pvs.edit', [
            'pv' => $pv,
            'promotions' => $this->promotionsDisponibles($user, $pv->promotion_id),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $user = $this->authenticatedUser($request);
        $this->authorizeRole($user, 'administrateur', 'agent_scolarite');
        $pv = $this->visiblePv($user, $id);
        $lockedOverride = $this->ensureEditable($pv, $user);

        $this->nettoyerMembres($request);
        $data = $request->validate([
            'promotion_id' => $this->reglePromotion($request, $pv->id),
            'date_deliberation' => ['nullable', 'date'],
            'president_jury' => ['nullable', 'string', 'max:255'],
            'fichier' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            ...$this->reglesMembres(),
        ], $this->messagesPv());

        abort_if(
            (int) $data['promotion_id'] !== (int) $pv->promotion_id && $pv->resultats()->exists(),
            422,
            'La promotion ne peut pas changer après la saisie des résultats.',
        );

        $oldFilePath = $pv->fichier_path;
        $newFilePath = $this->storePrivateFile($request);
        if ($newFilePath !== null) {
            $data['fichier_path'] = $newFilePath;
        }

        $membres = $data['membres'] ?? [];
        $data['reference'] = Promotion::findOrFail($data['promotion_id'])->referencePv();
        $data['president_jury'] = $this->presidentDe($membres) ?? ($data['president_jury'] ?? null);
        unset($data['fichier'], $data['membres']);
        DB::transaction(function () use ($pv, $data, $membres): void {
            $pv->update($data);
            $this->syncMembres($pv, $membres);
        });

        if ($newFilePath !== null && $oldFilePath !== null) {
            Storage::disk('local')->delete($oldFilePath);
        }

        if ($lockedOverride) {
            $this->logLockedOverride($pv, 'update');
        }
        Journal::enregistrer('pv.updated', $pv->reference, $request->method().' '.$request->path());

        return redirect()->route('pvs.show', $pv)->with('success', 'PV modifié avec succès.');
    }

    public function valider(Request $request, Pv $pv)
    {
        $user = $this->authenticatedUser($request);
        $this->authorizeRole($user, 'administrateur', 'chef_departement');
        $pv = $this->visiblePv($user, (string) $pv->getKey());
        abort_unless($pv->statut === 'brouillon', 422, 'Seul un PV brouillon peut être validé.');

        $pv->update([
            'statut' => 'valide',
            'valide_par' => $user->id,
            'date_validation' => now(),
        ]);
        Journal::enregistrer('pv.validated', $pv->reference, 'PV validé.');

        return back()->with('success', 'PV validé.');
    }

    public function archiver(Request $request, Pv $pv)
    {
        $user = $this->authenticatedUser($request);
        $this->authorizeRole($user, 'administrateur', 'chef_departement');
        $pv = $this->visiblePv($user, (string) $pv->getKey());
        abort_unless($pv->statut === 'valide', 422, 'Seul un PV validé peut être archivé.');

        $pv->update(['statut' => 'archive']);
        Journal::enregistrer('pv.archived', $pv->reference, 'PV archivé.');

        return back()->with('success', 'PV archivé.');
    }

    public function fichier(Request $request, Pv $pv)
    {
        $pv = $this->visiblePv($this->authenticatedUser($request), (string) $pv->getKey());
        abort_unless(
            $pv->fichier_path && Storage::disk('local')->exists($pv->fichier_path),
            404,
            'Le fichier de ce PV est introuvable.',
        );

        Journal::enregistrer('pv.scan_consulte', $pv->reference, 'Fichier du PV consulté.');

        $filename = basename($pv->fichier_path);

        return response()->file(
            Storage::disk('local')->path($pv->fichier_path),
            ['Content-Disposition' => HeaderUtils::makeDisposition('inline', $filename)],
        );
    }

    /** Saisie manuelle d'un résultat (création de l'étudiant au besoin). */
    public function addResultat(Request $request, Pv $pv)
    {
        $user = $this->authenticatedUser($request);
        $this->authorizeRole($user, 'administrateur', 'agent_scolarite');
        $pv = $this->visiblePv($user, (string) $pv->getKey());
        $lockedOverride = $this->ensureEditable($pv, $user);

        $data = $request->validate([
            'matricule' => ['required', 'string', 'max:255'],
            'nom' => ['nullable', 'string', 'max:255'],
            'prenoms' => ['nullable', 'string', 'max:255'],
            'moyenne' => ['nullable', 'numeric', 'between:0,20'],
            'credits_valides' => ['nullable', 'numeric', 'min:0'],
            'decision' => ['nullable', Rule::in(['admis', 'ajourne', 'rattrapage'])],
        ]);

        $matricule = trim($data['matricule']);
        $etudiant = Etudiant::where('matricule', $matricule)->first();

        if ($etudiant === null) {
            if (blank($data['nom'] ?? null) || blank($data['prenoms'] ?? null)) {
                throw ValidationException::withMessages([
                    'nom' => 'Nom et prénoms sont requis pour créer un nouvel étudiant.',
                ]);
            }
            $etudiant = Etudiant::create([
                'promotion_id' => $pv->promotion_id,
                'matricule' => $matricule,
                'nom' => trim($data['nom']),
                'prenoms' => trim($data['prenoms']),
            ]);
        } elseif ((int) $etudiant->promotion_id !== (int) $pv->promotion_id) {
            throw ValidationException::withMessages([
                'matricule' => 'Cet étudiant est rattaché à une autre promotion.',
            ]);
        }

        Resultat::updateOrCreate(
            ['pv_id' => $pv->id, 'etudiant_id' => $etudiant->id],
            [
                'moyenne' => $data['moyenne'] ?? null,
                'credits_valides' => $data['credits_valides'] ?? 0,
                'decision' => $data['decision'] ?? null,
            ],
        );

        if ($lockedOverride) {
            $this->logLockedOverride($pv, 'resultat');
        }
        Journal::enregistrer('pv.results.saved', $pv->reference, 'Résultat saisi pour '.$matricule.'.');

        return back()->with('success', 'Résultat enregistré.');
    }

    public function storeResultats(Request $request, Pv $pv)
    {
        $user = $this->authenticatedUser($request);
        $this->authorizeRole($user, 'administrateur', 'agent_scolarite');
        $pv = $this->visiblePv($user, (string) $pv->getKey());
        $lockedOverride = $this->ensureEditable($pv, $user);

        $data = $request->validate([
            'resultats' => ['required', 'array'],
            'resultats.*.etudiant_id' => ['required', 'integer', 'exists:etudiants,id'],
            'resultats.*.moyenne' => ['nullable', 'numeric', 'between:0,20'],
            'resultats.*.credits_valides' => ['nullable', 'numeric', 'min:0'],
            'resultats.*.decision' => ['nullable', Rule::in(['admis', 'ajourne', 'rattrapage'])],
        ]);

        DB::transaction(function () use ($data, $pv): void {
            foreach ($data['resultats'] as $resultat) {
                $etudiant = $pv->promotion->etudiants()->find($resultat['etudiant_id']);
                abort_unless($etudiant, 422, 'L’étudiant ne fait pas partie de la promotion du PV.');

                Resultat::updateOrCreate(
                    ['pv_id' => $pv->id, 'etudiant_id' => $etudiant->id],
                    [
                        'moyenne' => $resultat['moyenne'] ?? null,
                        'credits_valides' => $resultat['credits_valides'] ?? 0,
                        'decision' => $resultat['decision'] ?? null,
                    ],
                );
            }
        });

        if ($lockedOverride) {
            $this->logLockedOverride($pv, 'resultats');
        }
        Journal::enregistrer('pv.results.saved', $pv->reference, 'Résultats enregistrés.');

        return back()->with('success', 'Résultats enregistrés.');
    }

    /** Toutes les promotions visibles : chacune peut avoir un PV annuel. */
    private function promotionsDisponibles(User $user, ?int $inclure = null)
    {
        return Promotion::visiblePar($user)
            ->with(['annee', 'filiere', 'niveau'])
            ->get()
            ->sortBy(fn (Promotion $p) => $p->libelle)
            ->values();
    }

    /** Une promotion ne peut avoir qu'un PV annuel. */
    private function reglePromotion(Request $request, ?int $ignorer = null): array
    {
        return [
            'required',
            'exists:promotions,id',
            Rule::unique('pvs', 'promotion_id')->ignore($ignorer),
        ];
    }

    private function messagesPv(): array
    {
        return [
            'promotion_id.unique' => 'Un PV existe déjà pour cette classe et cette année.',
        ];
    }

    /** Retire les lignes de jury vides avant validation (le formulaire en envoie toujours une). */
    private function nettoyerMembres(Request $request): void
    {
        $request->merge([
            'membres' => collect($request->input('membres', []))
                ->filter(fn ($m) => is_array($m) && filled($m['nom'] ?? null))
                ->values()
                ->all(),
        ]);
    }

    private function reglesMembres(): array
    {
        return [
            'membres' => ['nullable', 'array', 'max:20'],
            'membres.*.nom' => ['required', 'string', 'max:255'],
            'membres.*.fonction' => ['nullable', 'string', 'max:255'],
            'membres.*.president' => ['nullable', 'boolean'],
        ];
    }

    private function presidentDe(array $membres): ?string
    {
        foreach ($membres as $m) {
            if (filter_var($m['president'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                return $m['nom'];
            }
        }

        return null;
    }

    private function syncMembres(Pv $pv, array $membres): void
    {
        $pv->membres()->delete();

        $dejaPresident = false;
        foreach ($membres as $m) {
            $estPresident = ! $dejaPresident && filter_var($m['president'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $dejaPresident = $dejaPresident || $estPresident;

            $pv->membres()->create([
                'nom' => trim($m['nom']),
                'fonction' => filled($m['fonction'] ?? null) ? trim($m['fonction']) : null,
                'president' => $estPresident,
            ]);
        }
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function authorizeRole(User $user, string ...$roles): void
    {
        abort_unless($user->isRole(...$roles), 403);
    }

    private function visiblePv(User $user, string $id): Pv
    {
        return Pv::visiblePar($user)->with(self::PV_RELATIONS)->findOrFail($id);
    }

    private function ensureEditable(Pv $pv, User $user): bool
    {
        if (! in_array($pv->statut, ['valide', 'archive'], true)) {
            return false;
        }

        abort_unless($user->isRole('administrateur'), 422, 'Ce PV est verrouillé.');

        return true;
    }

    private function logLockedOverride(Pv $pv, string $operation): void
    {
        Journal::enregistrer(
            'pv.locked_'.$operation.'_override',
            $pv->reference,
            'Modification administrative d’un PV '.$pv->statut.'.',
        );
    }

    private function storePrivateFile(Request $request): ?string
    {
        if (! $request->hasFile('fichier')) {
            return null;
        }

        $path = $request->file('fichier')->store('pvs', 'local');
        abort_unless(is_string($path), 500, 'Le fichier du PV n’a pas pu être enregistré.');

        return $path;
    }
}
