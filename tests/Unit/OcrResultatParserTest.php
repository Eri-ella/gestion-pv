<?php

use App\Services\OcrResultatParser;

it('extracts valid and doubtful result lines while ignoring headers and blank lines', function () {
    $texte = "Matricule Nom Prénoms Moyenne Décision\n"
        ."2026001 AGBO Jean 12,5 30 admis\n"
        ."2026002 MARIE Dupont admis\n\n";

    $lignes = (new OcrResultatParser)->lignes($texte);

    expect($lignes)->toHaveCount(2)
        ->and($lignes[0]['matricule'])->toBe('2026001')
        ->and($lignes[0]['nom'])->toBe('AGBO')
        ->and($lignes[0]['prenoms'])->toBe('Jean')
        ->and($lignes[0]['moyenne'])->toBe('12.5')
        ->and($lignes[0]['credits_valides'])->toBe('30')
        ->and($lignes[0]['decision'])->toBe('admis')
        ->and($lignes[0]['erreurs'])->toBe([])
        ->and($lignes[1]['erreurs'])->toContain('À vérifier : moyenne non détectée ou hors de la plage 0–20.');
});
