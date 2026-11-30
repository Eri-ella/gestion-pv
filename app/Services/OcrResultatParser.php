<?php

namespace App\Services;

class OcrResultatParser
{
    /**
     * @return list<array{
     *     matricule: string,
     *     nom: string,
     *     prenoms: string,
     *     moyenne: string,
     *     credits_valides: string,
     *     decision: ?string,
     *     ligne: int,
     *     erreurs: list<string>
     * }>
     */
    public function lignes(string $texte): array
    {
        $lignes = [];
        $lignesBrutes = preg_split('/\R/u', $texte) ?: [];

        foreach ($lignesBrutes as $index => $brute) {
            $brute = trim($brute);
            if ($brute === '' || $this->estEntete($brute)) {
                continue;
            }

            $matricule = $this->matricule($brute);
            $nombres = $this->nombres($brute);
            $moyenne = '';
            $positionMoyenne = null;
            foreach ($nombres as $nombre) {
                $valeur = (float) str_replace(',', '.', $nombre['texte']);
                if ($valeur >= 0 && $valeur <= 20) {
                    $moyenne = str_replace(',', '.', $nombre['texte']);
                    $positionMoyenne = $nombre['position'];
                    break;
                }
            }

            $creditsValides = '';
            if ($positionMoyenne !== null) {
                foreach ($nombres as $nombre) {
                    if ($nombre['position'] > $positionMoyenne) {
                        $creditsValides = str_replace(',', '.', $nombre['texte']);
                        break;
                    }
                }
            }

            $decision = $this->decision($brute);
            $noms = $this->noms($brute, $matricule, $moyenne, $creditsValides, $decision);
            $erreurs = [];
            if ($matricule === '') {
                $erreurs[] = 'À vérifier : matricule non détecté.';
            }
            if ($moyenne === '') {
                $erreurs[] = 'À vérifier : moyenne non détectée ou hors de la plage 0–20.';
            }

            $lignes[] = [
                'matricule' => $matricule,
                'nom' => array_shift($noms) ?? '',
                'prenoms' => implode(' ', $noms),
                'moyenne' => $moyenne,
                'credits_valides' => $creditsValides,
                'decision' => $decision,
                'ligne' => $index + 1,
                'erreurs' => $erreurs,
            ];
        }

        return $lignes;
    }

    private function estEntete(string $ligne): bool
    {
        return preg_match('/\b(?:matricule|moyenne|décision|decision)\b/iu', $ligne) === 1
            && preg_match('/(?<![\d.,-])\d+(?:[.,]\d+)?(?![\d.,])/u', $ligne) !== 1;
    }

    private function matricule(string $ligne): string
    {
        preg_match_all(
            '/(?<![\p{L}\p{N}])[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*(?![\p{L}\p{N}])/u',
            $ligne,
            $correspondances,
        );

        $candidats = array_values(array_filter(
            $correspondances[0],
            fn (string $jeton) => mb_strlen(str_replace('-', '', $jeton)) >= 4
                && $this->decision($jeton) === null,
        ));

        foreach ($candidats as $candidat) {
            if (preg_match('/\d/u', $candidat) === 1) {
                return $candidat;
            }
        }

        return $candidats[0] ?? '';
    }

    /**
     * @return list<array{texte: string, position: int}>
     */
    private function nombres(string $ligne): array
    {
        preg_match_all(
            '/(?<![\d.,-])\d+(?:[.,]\d+)?(?![\d.,])/u',
            $ligne,
            $correspondances,
            PREG_OFFSET_CAPTURE,
        );

        return array_map(
            fn (array $correspondance) => [
                'texte' => $correspondance[0],
                'position' => $correspondance[1],
            ],
            $correspondances[0],
        );
    }

    private function decision(string $texte): ?string
    {
        return match (true) {
            preg_match('/\badmis\b/iu', $texte) === 1 => 'admis',
            preg_match('/\bajourn[eé]\b/iu', $texte) === 1 => 'ajourne',
            preg_match('/\brattrapage\b/iu', $texte) === 1 => 'rattrapage',
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    private function noms(
        string $ligne,
        string $matricule,
        string $moyenne,
        string $creditsValides,
        ?string $decision,
    ): array {
        $noms = [];
        foreach (preg_split('/\s+/u', $ligne) ?: [] as $jeton) {
            $jeton = trim($jeton, " \t\n\r\0\x0B,;:()[]{}");
            if (
                $jeton === ''
                || $jeton === $matricule
                || str_replace(',', '.', $jeton) === $moyenne
                || str_replace(',', '.', $jeton) === $creditsValides
                || ($decision !== null && $this->decision($jeton) === $decision)
                || preg_match('/^\d+(?:[.,]\d+)?$/u', $jeton) === 1
            ) {
                continue;
            }

            $noms[] = $jeton;
        }

        return $noms;
    }
}
