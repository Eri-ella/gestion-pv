<?php

namespace App\Http\Controllers;

use App\Models\Etudiant;
use App\Models\User;
use App\Support\Journal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class EtudiantController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $etudiants = Etudiant::query()
            ->whereHas('resultats.pv', fn (Builder $query) => $query->visiblePar($user))
            ->with(['promotion.annee', 'promotion.filiere', 'promotion.niveau'])
            ->when($request->input('q'), fn ($q, $value) => $q->where(function ($q) use ($value) {
                $q->where('matricule', 'like', "%{$value}%")
                    ->orWhere('nom', 'like', "%{$value}%")
                    ->orWhere('prenoms', 'like', "%{$value}%");
            }))
            ->orderBy('nom')
            ->paginate(15)
            ->withQueryString();

        return view('etudiants.index', compact('etudiants'));
    }

    public function show(Request $request, Etudiant $etudiant)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $etudiant = Etudiant::query()
            ->whereHas('resultats.pv', fn (Builder $query) => $query->visiblePar($user))
            ->with([
                'promotion.annee',
                'promotion.filiere',
                'promotion.niveau',
                'resultats' => fn ($query) => $query
                    ->whereHas('pv', fn (Builder $pv) => $pv->visiblePar($user))
                    ->with(['pv.promotion.annee', 'pv.promotion.filiere', 'pv.promotion.niveau']),
            ])
            ->findOrFail($etudiant->getKey());

        Journal::enregistrer('etudiant.consulte', $etudiant->matricule, 'Consultation de la fiche étudiant.');

        return view('etudiants.show', compact('etudiant'));
    }
}
