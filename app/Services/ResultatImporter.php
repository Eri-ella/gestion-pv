<?php

namespace App\Services;

use App\Models\Etudiant;
use App\Models\Promotion;
use App\Models\Pv;
use App\Models\Resultat;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Lecture, contrôle et import des résultats depuis un fichier CSV ou Excel (.xlsx / .xls).
 * Colonnes : matricule*, moyenne*, nom, prenoms, credits_valides, decision (admis | ajourne | rattrapage).
 */
class ResultatImporter
{
    public const DECISIONS = ['admis', 'ajourne', 'rattrapage'];

    private const ALIAS = [
        'prenom' => 'prenoms',
        'noms' => 'nom',
        'credits' => 'credits_valides',
        'credit' => 'credits_valides',
        'credits_valide' => 'credits_valides',
        'moy' => 'moyenne',
        'moyenne_generale' => 'moyenne',
        'mat' => 'matricule',
    ];

    public static function excelDisponible(): bool
    {
        return class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class);
    }

    /**
     * Analyse un fichier sans rien écrire en base.
     *
     * @return array{lignes: list<array<string,mixed>>, total: int, valides: int, rejetees: int}
     *
     * @throws RuntimeException si le fichier est illisible ou sans colonnes obligatoires
     */
    public function analyser(string $chemin, string $extension, ?int $promotionId = null): array
    {
        [$entetes, $brutes] = $this->lire($chemin, strtolower($extension));

        $index = [];
        foreach ($entetes as $i => $entete) {
            $cle = $this->normaliser((string) $entete);
            $cle = self::ALIAS[$cle] ?? $cle;
            $index[$cle] ??= $i;
        }

        if (! isset($index['matricule']) || ! isset($index['moyenne'])) {
            throw new RuntimeException('Le fichier doit contenir au minimum les colonnes « matricule » et « moyenne » sur la première ligne.');
        }

        $valeur = fn (array $valeurs, string $cle): string => isset($index[$cle])
            ? trim((string) ($valeurs[$index[$cle]] ?? ''))
            : '';

        $lignes = [];
        foreach ($brutes as $brute) {
            $v = $brute['valeurs'];
            if (trim(implode('', array_map(fn ($x) => (string) $x, $v))) === '') {
                continue;
            }
            $lignes[] = [
                'ligne' => $brute['ligne'],
                'matricule' => $valeur($v, 'matricule'),
                'nom' => $valeur($v, 'nom'),
                'prenoms' => $valeur($v, 'prenoms'),
                'moyenne' => str_replace(',', '.', $valeur($v, 'moyenne')),
                'credits_valides' => str_replace(',', '.', $valeur($v, 'credits_valides')),
                'decision' => $this->normaliser($valeur($v, 'decision')),
                'erreurs' => [],
            ];
        }

        $existants = Etudiant::whereIn('matricule', array_values(array_filter(array_column($lignes, 'matricule'))))
            ->get()->keyBy('matricule');

        $vus = [];
        foreach ($lignes as &$l) {
            $e = [];

            if ($l['matricule'] === '') {
                $e[] = 'Matricule manquant.';
            } elseif (isset($vus[$l['matricule']])) {
                $e[] = 'Doublon : ce matricule est déjà présent à la ligne '.$vus[$l['matricule']].'.';
            } else {
                $vus[$l['matricule']] = $l['ligne'];
            }

            if ($l['moyenne'] !== '' && (! is_numeric($l['moyenne']) || $l['moyenne'] < 0 || $l['moyenne'] > 20)) {
                $e[] = 'Moyenne invalide (attendu : nombre entre 0 et 20).';
            }
            if ($l['credits_valides'] !== '' && (! is_numeric($l['credits_valides']) || $l['credits_valides'] < 0)) {
                $e[] = 'Crédits validés invalides.';
            }
            if ($l['decision'] !== '') {
                $l['decision'] = match (true) {
                    str_starts_with($l['decision'], 'admis') => 'admis',
                    str_starts_with($l['decision'], 'ajourn') => 'ajourne',
                    str_starts_with($l['decision'], 'rattrap') => 'rattrapage',
                    default => $l['decision'],
                };
                if (! in_array($l['decision'], self::DECISIONS, true)) {
                    $e[] = 'Décision invalide (admis, ajourne ou rattrapage).';
                }
            }

            $etudiant = $l['matricule'] !== '' ? $existants->get($l['matricule']) : null;
            if ($l['matricule'] !== '' && $etudiant === null && ($l['nom'] === '' || $l['prenoms'] === '')) {
                $e[] = 'Nom et prénoms requis pour créer un nouvel étudiant.';
            }
            if ($etudiant !== null && $promotionId !== null && (int) $etudiant->promotion_id !== $promotionId) {
                $e[] = 'Cet étudiant est déjà rattaché à une autre promotion.';
            }

            $l['erreurs'] = $e;
        }
        unset($l);

        $rejetees = count(array_filter($lignes, fn ($l) => $l['erreurs'] !== []));

        return [
            'lignes' => $lignes,
            'total' => count($lignes),
            'valides' => count($lignes) - $rejetees,
            'rejetees' => $rejetees,
        ];
    }

    /**
     * Écrit les lignes valides en base.
     *
     * @param  list<array<string,mixed>>  $lignes  (issues de analyser())
     * @return array{0: int, 1: list<array{ligne:int, message:string}>}
     */
    public function importer(Pv $pv, Promotion $promotion, array $lignes): array
    {
        $importees = 0;
        $rejets = [];

        foreach ($lignes as $l) {
            if ($l['erreurs'] !== []) {
                $rejets[] = ['ligne' => $l['ligne'], 'message' => implode(' ', $l['erreurs'])];

                continue;
            }

            $etudiant = Etudiant::firstOrCreate(
                ['matricule' => $l['matricule']],
                ['promotion_id' => $promotion->id, 'nom' => $l['nom'], 'prenoms' => $l['prenoms']],
            );

            if ((int) $etudiant->promotion_id !== (int) $promotion->id) {
                $rejets[] = ['ligne' => $l['ligne'], 'message' => 'Cet étudiant est déjà rattaché à une autre promotion.'];

                continue;
            }

            Resultat::updateOrCreate(
                ['pv_id' => $pv->id, 'etudiant_id' => $etudiant->id],
                [
                    'moyenne' => $l['moyenne'] === '' ? null : $l['moyenne'],
                    'credits_valides' => $l['credits_valides'] === '' ? 0 : $l['credits_valides'],
                    'decision' => $l['decision'] === '' ? null : $l['decision'],
                ],
            );
            $importees++;
        }

        return [$importees, $rejets];
    }

    /** @return array{0: list<string>, 1: list<array{ligne:int, valeurs:list<mixed>}>} */
    private function lire(string $chemin, string $extension): array
    {
        $matrice = in_array($extension, ['xlsx', 'xls'], true)
            ? $this->lireExcel($chemin)
            : $this->lireCsv($chemin);

        if ($matrice === []) {
            throw new RuntimeException('Le fichier est vide.');
        }

        $entetes = array_map(fn ($h) => (string) $h, array_shift($matrice));
        $lignes = [];
        foreach ($matrice as $i => $valeurs) {
            $lignes[] = ['ligne' => $i + 2, 'valeurs' => $valeurs];
        }

        return [$entetes, $lignes];
    }

    /** @return list<list<mixed>> */
    private function lireExcel(string $chemin): array
    {
        if (! self::excelDisponible()) {
            throw new RuntimeException('La lecture des fichiers Excel nécessite la bibliothèque phpoffice/phpspreadsheet (composer require phpoffice/phpspreadsheet). En attendant, enregistrez le fichier au format CSV.');
        }

        try {
            $feuille = \PhpOffice\PhpSpreadsheet\IOFactory::load($chemin)->getActiveSheet();

            return array_values($feuille->toArray(null, true, true, false));
        } catch (\Throwable $e) {
            throw new RuntimeException('Impossible de lire ce fichier Excel : '.$e->getMessage());
        }
    }

    /** @return list<list<mixed>> */
    private function lireCsv(string $chemin): array
    {
        $contenu = @file_get_contents($chemin);
        if ($contenu === false) {
            throw new RuntimeException('Impossible de lire le fichier importé.');
        }

        $contenu = preg_replace('/^\xEF\xBB\xBF/', '', $contenu);
        if (! mb_check_encoding($contenu, 'UTF-8')) {
            $contenu = mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252');
        }

        $premiere = strtok($contenu, "\n") ?: '';
        $separateur = collect([';' => substr_count($premiere, ';'), ',' => substr_count($premiere, ','), "\t" => substr_count($premiere, "\t")])
            ->sortDesc()->keys()->first();

        $flux = fopen('php://temp', 'r+');
        fwrite($flux, $contenu);
        rewind($flux);

        $matrice = [];
        while (($ligne = fgetcsv($flux, 0, $separateur)) !== false) {
            $matrice[] = $ligne;
        }
        fclose($flux);

        return $matrice;
    }

    private function normaliser(string $texte): string
    {
        $texte = preg_replace('/^\xEF\xBB\xBF/', '', $texte);

        return trim((string) Str::of(Str::ascii($texte))->lower()->replaceMatches('/[^a-z0-9]+/', '_'), '_');
    }
}
