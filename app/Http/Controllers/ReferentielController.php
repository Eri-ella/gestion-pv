<?php

namespace App\Http\Controllers;

use App\Models\AnneeUniversitaire;
use App\Models\Departement;
use App\Models\Filiere;
use App\Models\Niveau;
use App\Models\Promotion;
use App\Models\User;
use App\Support\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReferentielController extends Controller
{
    public function index()
    {
        return view('referentiels.index', [
            'annees' => AnneeUniversitaire::orderByDesc('libelle')->get(),
            'filieres' => Filiere::with('departement')->orderBy('libelle')->get(),
            'niveaux' => Niveau::orderBy('ordre')->get(),
            'departements' => Departement::orderBy('libelle')->get(),
        ]);
    }

    public function store(Request $request, string $type)
    {
        $data = $this->validateType($request, $type);

        if ($type === 'annees') {
            $data['courante'] = $request->boolean('courante');
        }

        DB::transaction(function () use ($type, $data) {
            if ($type === 'annees' && $data['courante']) {
                AnneeUniversitaire::query()->update(['courante' => false]);
            }

            match ($type) {
                'annees' => AnneeUniversitaire::create($data),
                'departements' => Departement::create($data),
                'filieres' => Filiere::create($data),
                'niveaux' => Niveau::create($data),
                default => abort(404),
            };
        });

        Journal::enregistrer('referentiel.created', $type, $data['libelle'] ?? null);

        return back()->with('success', 'Référentiel ajouté.');
    }

    /** Une seule année courante à la fois : les autres sont désactivées automatiquement. */
    public function definirCourante(AnneeUniversitaire $annee)
    {
        DB::transaction(function () use ($annee) {
            AnneeUniversitaire::query()->update(['courante' => false]);
            $annee->update(['courante' => true]);
        });

        Journal::enregistrer('referentiel.current_year', 'annees', 'Année courante : '.$annee->libelle);

        return back()->with('success', 'L’année '.$annee->libelle.' est maintenant l’année courante.');
    }

    public function destroy(string $type, int $id)
    {
        $model = match ($type) {
            'annees' => AnneeUniversitaire::findOrFail($id),
            'departements' => Departement::findOrFail($id),
            'filieres' => Filiere::findOrFail($id),
            'niveaux' => Niveau::findOrFail($id),
            default => abort(404),
        };

        if ($raison = $this->raisonBlocage($type, $model)) {
            return back()->with('error', $raison);
        }

        try {
            $model->delete();
        } catch (\Throwable) {
            return back()->with('error', 'Cet élément est utilisé ailleurs et ne peut pas être supprimé.');
        }

        Journal::enregistrer('referentiel.deleted', $type, $model->libelle ?? null);

        return back()->with('success', 'Référentiel supprimé.');
    }

    /** Interdit la suppression d'un élément déjà utilisé (PV, promotions, comptes). */
    private function raisonBlocage(string $type, $model): ?string
    {
        return match ($type) {
            'annees' => $model->courante
                ? 'Impossible de supprimer l’année courante : choisissez d’abord une autre année courante.'
                : (Promotion::where('annee_universitaire_id', $model->id)->exists()
                    ? 'Cette année est utilisée par des promotions / PV : suppression impossible.' : null),
            'filieres' => Promotion::where('filiere_id', $model->id)->exists()
                ? 'Cette filière est utilisée par des promotions / PV : suppression impossible.' : null,
            'niveaux' => Promotion::where('niveau_id', $model->id)->exists()
                ? 'Ce niveau est utilisé par des promotions / PV : suppression impossible.' : null,
            'departements' => Filiere::where('departement_id', $model->id)->exists() || User::where('departement_id', $model->id)->exists()
                ? 'Ce département est utilisé par des filières ou des comptes : suppression impossible.' : null,
            default => null,
        };
    }

    private function validateType(Request $request, string $type): array
    {
        return match ($type) {
            'annees' => $request->validate([
                'libelle' => ['required', 'string', 'max:255', 'unique:annee_universitaires,libelle', $this->regleAnnee()],
                'courante' => ['sometimes', 'boolean'],
            ]),
            'departements' => $request->validate([
                'libelle' => ['required', 'string', 'max:255'],
                'code' => ['required', 'string', 'max:50', 'unique:departements,code'],
            ]),
            'filieres' => $request->validate([
                'departement_id' => ['required', 'integer', 'exists:departements,id'],
                'libelle' => ['required', 'string', 'max:255'],
                'code' => ['required', 'string', 'max:50', 'unique:filieres,code'],
            ]),
            'niveaux' => $request->validate([
                'libelle' => ['required', 'string', 'max:255'],
                'ordre' => ['required', 'integer', 'min:1', 'unique:niveaux,ordre'],
            ]),
            default => abort(404),
        };
    }

    /** Format AAAA-AAAA (années consécutives) et pas d'écart de plus d'un an avec la dernière année. */
    private function regleAnnee(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (! preg_match('/^(\d{4})-(\d{4})$/', (string) $value, $m) || (int) $m[2] !== (int) $m[1] + 1) {
                $fail('Le format doit être AAAA-AAAA avec deux années consécutives (ex. 2026-2027).');

                return;
            }

            $derniere = AnneeUniversitaire::orderByDesc('libelle')->value('libelle');
            if ($derniere && preg_match('/^(\d{4})-/', $derniere, $d) && (int) $m[1] > (int) $d[1] + 1) {
                $attendue = ((int) $d[1] + 1).'-'.((int) $d[1] + 2);
                $fail("L’année suivant {$derniere} est {$attendue} : on ne peut pas sauter d’année.");
            }
        };
    }
}
