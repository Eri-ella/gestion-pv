<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pv->reference }}</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        body { color: #172033; font: 12px Arial, sans-serif; }
        h1 { margin: 0 0 4px; font-size: 20px; }
        h2 { margin: 22px 0 8px; font-size: 14px; }
        p { margin: 4px 0; }
        .brouillon { margin: 0 0 14px; padding: 8px; border: 2px solid #b91c1c; color: #b91c1c; font-size: 18px; font-weight: bold; text-align: center; }
        .metadata { margin-top: 16px; }
        .metadata td { width: 25%; border: 0; vertical-align: top; }
        .metadata strong { display: block; margin-bottom: 3px; color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7px 8px; border: 1px solid #cbd5e1; text-align: left; }
        th { background: #f1f5f9; }
        .summary { display: flex; flex-wrap: wrap; gap: 18px; margin-top: 14px; }
        .actions { margin-bottom: 16px; }
        @media print {
            .actions { display: none; }
            body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">Imprimer / Enregistrer en PDF</button>
    </div>

    @if ($pv->statut === 'brouillon')
        <div class="brouillon">BROUILLON</div>
    @endif

    <h1>{{ $pv->reference }}</h1>
    <table class="metadata">
        <tbody>
            <tr>
                <td><p><strong>Année</strong>{{ $pv->promotion->annee->libelle }}</p></td>
                <td><p><strong>Niveau</strong>{{ $pv->promotion->niveau->libelle }}</p></td>
                <td><p><strong>Filière</strong>{{ $pv->promotion->filiere->code }} — {{ $pv->promotion->filiere->libelle }}</p></td>
                <td><p><strong>Classe</strong>{{ $pv->promotion->classe }}</p></td>
            </tr>
            <tr>
                <td><p><strong>Statut</strong>{{ ucfirst($pv->statut) }}</p></td>
                <td><p><strong>Date de délibération</strong>{{ $pv->date_deliberation?->format('d/m/Y') ?? '—' }}</p></td>
                <td colspan="2"><p><strong>Président du jury</strong>{{ $pv->president_jury ?? '—' }}</p></td>
            </tr>
        </tbody>
    </table>

    <h2>Résultats</h2>
    <table>
        <thead>
            <tr>
                <th>Matricule</th>
                <th>Nom</th>
                <th>Prénoms</th>
                <th>Moyenne</th>
                <th>Crédits validés</th>
                <th>Décision</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($resultats as $resultat)
                <tr>
                    <td>{{ $resultat->etudiant->matricule }}</td>
                    <td>{{ $resultat->etudiant->nom }}</td>
                    <td>{{ $resultat->etudiant->prenoms }}</td>
                    <td>{{ $resultat->moyenne !== null ? number_format((float) $resultat->moyenne, 2, ',', ' ') : '—' }}</td>
                    <td>{{ (float) $resultat->credits_valides }}</td>
                    <td>{{ match ($resultat->decision) {
                        'admis' => 'Admis',
                        'ajourne' => 'Ajourné',
                        'rattrapage' => 'Rattrapage',
                        default => '—',
                    } }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Aucun résultat pour ce PV.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        <span>Effectif : {{ $comptes['effectif'] }}</span>
        <span>Admis : {{ $comptes['admis'] }}</span>
        <span>Ajournés : {{ $comptes['ajournes'] }}</span>
        <span>Rattrapage : {{ $comptes['rattrapage'] }}</span>
        <span>Taux de réussite : {{ $comptes['taux'] !== null ? $comptes['taux'].' %' : '—' }}</span>
    </div>
</body>
</html>
