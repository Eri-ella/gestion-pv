<?php

namespace Database\Seeders;

use App\Models\AnneeUniversitaire;
use App\Models\Filiere;
use App\Models\Niveau;
use App\Models\Promotion;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (AnneeUniversitaire::all() as $annee) {
            foreach (Filiere::all() as $filiere) {
                foreach (Niveau::all() as $niveau) {
                    foreach ($this->classes($filiere, $niveau) as $classe) {
                        Promotion::firstOrCreate([
                            'annee_universitaire_id' => $annee->id,
                            'filiere_id' => $filiere->id,
                            'niveau_id' => $niveau->id,
                            'classe' => $classe,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Classes par filière et niveau (données de démonstration, à adapter).
     * Clé = code de la filière + ordre du niveau. Absent = une seule classe : A.
     */
    private const CLASSES = [
        'IG1' => ['A', 'B', 'C'],
        'IG2' => ['A', 'B'],
        'IG3' => ['A'],
        'SI1' => ['A', 'B'],
        'CG2' => ['A', 'B', 'C', 'D'],
    ];

    private function classes(Filiere $filiere, Niveau $niveau): array
    {
        return self::CLASSES[$filiere->code.$niveau->ordre] ?? ['A'];
    }
}
