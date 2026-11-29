<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $fillable = ['annee_universitaire_id', 'filiere_id', 'niveau_id', 'classe'];

    /** Promotions que l'utilisateur a le droit de voir (même règle que pour les PV). */
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        if ($user->isRole('administrateur', 'agent_scolarite', 'enseignant')) {
            return $query;
        }

        if (! $user->isRole('chef_departement') || ! $user->departement_id) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas(
            'filiere',
            fn (Builder $filieres) => $filieres->where('departement_id', $user->departement_id),
        );
    }

    /** Ex. « GEST · L1 · 2025-2026 » (relations annee, filiere, niveau à charger pour éviter le N+1). */
    public function getLibelleAttribute(): string
    {
        return implode(' · ', array_filter([
            $this->filiere?->code,
            $this->niveau?->libelle,
            $this->classe ? 'Classe '.$this->classe : null,
            $this->annee?->libelle,
        ]));
    }

    /** Ex. « IG2-A-2026-2027 » */
    public function referencePv(): string
    {
        $this->loadMissing(['filiere', 'niveau', 'annee']);

        return $this->filiere->code.$this->niveau->ordre.'-'.$this->classe.'-'.$this->annee->libelle;
    }

    public function annee()
    {
        return $this->belongsTo(AnneeUniversitaire::class, 'annee_universitaire_id');
    }

    public function filiere()
    {
        return $this->belongsTo(Filiere::class);
    }

    public function niveau()
    {
        return $this->belongsTo(Niveau::class);
    }

    public function etudiants()
    {
        return $this->hasMany(Etudiant::class);
    }

    public function pv()
    {
        return $this->hasOne(Pv::class);
    }

    public function pvs()
    {
        return $this->hasMany(Pv::class);
    }
}
