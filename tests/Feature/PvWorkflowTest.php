<?php

use App\Models\AnneeUniversitaire;
use App\Models\Departement;
use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Niveau;
use App\Models\Promotion;
use App\Models\Pv;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

function createPvContext(string $suffix, string $statut = 'brouillon'): array
{
    $roles = collect(['administrateur', 'agent_scolarite', 'chef_departement'])
        ->mapWithKeys(fn (string $libelle) => [$libelle => Role::firstOrCreate(['libelle' => $libelle])]);
    $departement = Departement::create(['libelle' => 'Département '.$suffix, 'code' => 'D-'.$suffix]);
    $filiere = Filiere::create([
        'departement_id' => $departement->id,
        'libelle' => 'Filière '.$suffix,
        'code' => 'F-'.$suffix,
    ]);
    $annee = AnneeUniversitaire::create(['libelle' => 'Année '.$suffix, 'courante' => true]);
    $niveau = Niveau::create(['libelle' => 'Niveau '.$suffix, 'ordre' => 1]);
    $promotion = Promotion::create([
        'annee_universitaire_id' => $annee->id,
        'filiere_id' => $filiere->id,
        'niveau_id' => $niveau->id,
        'classe' => 'A',
    ]);
    $admin = User::factory()->create([
        'role_id' => $roles['administrateur']->id,
        'departement_id' => null,
        'actif' => true,
    ]);
    $agent = User::factory()->create([
        'role_id' => $roles['agent_scolarite']->id,
        'departement_id' => null,
        'actif' => true,
    ]);
    $chef = User::factory()->create([
        'role_id' => $roles['chef_departement']->id,
        'departement_id' => $departement->id,
        'actif' => true,
    ]);
    $chefSansDepartement = User::factory()->create([
        'role_id' => $roles['chef_departement']->id,
        'departement_id' => null,
        'actif' => true,
    ]);
    $pv = Pv::create([
        'promotion_id' => $promotion->id,
        'reference' => $promotion->referencePv(),
        'statut' => $statut,
        'cree_par' => $agent->id,
        'valide_par' => $statut === 'brouillon' ? null : $admin->id,
        'date_validation' => $statut === 'brouillon' ? null : now(),
    ]);
    $etudiant = Etudiant::create([
        'promotion_id' => $promotion->id,
        'matricule' => 'M-'.$suffix,
        'nom' => 'Nom',
        'prenoms' => 'Prénom '.$suffix,
    ]);
    Resultat::create([
        'pv_id' => $pv->id,
        'etudiant_id' => $etudiant->id,
        'moyenne' => 12,
        'credits_valides' => 60,
        'decision' => 'admis',
    ]);

    return compact(
        'admin',
        'agent',
        'annee',
        'chef',
        'chefSansDepartement',
        'departement',
        'etudiant',
        'filiere',
        'niveau',
        'promotion',
        'pv',
    );
}

function apercuImport($test, array $context, string $csv, string $classe = 'A'): string
{
    Storage::fake('local');

    $response = $test->post(route('pvs.import.store'), [
        'fichiers' => [UploadedFile::fake()->createWithContent('resultats.csv', $csv)],
        'lignes' => [[
            'annee_id' => $context['annee']->id,
            'filiere_id' => $context['filiere']->id,
            'niveau_id' => $context['niveau']->id,
            'classe' => $classe,
        ]],
    ]);
    $response->assertOk();

    return $response->viewData('token');
}

const CSV_ENTETE = "matricule,nom,prenoms,moyenne,credits_valides,decision\n";

it('imports through preview then confirmation', function () {
    $c = createPvContext('imp-ok');
    $this->actingAs($c['agent']);
    $token = apercuImport($this, $c, CSV_ENTETE."M-new1,Nom,Prenom,14,60,admis\nM-new2,Nom,Prenom,11,45,ajourne\n");

    $this->post(route('pvs.import.confirm'), ['token' => $token])
        ->assertRedirect(route('pvs.import'));

    $this->assertDatabaseHas('etudiants', ['matricule' => 'M-new1']);
    expect(Resultat::where('pv_id', $c['pv']->id)->count())->toBe(3);
});

it('imports valid rows and reports the malformed one', function () {
    $c = createPvContext('imp-bad');
    $this->actingAs($c['agent']);
    $token = apercuImport($this, $c, CSV_ENTETE."M-a,Nom,Prenom,13,60,admis\nM-b,Nom,Prenom,abc,60,admis\n");

    $this->post(route('pvs.import.confirm'), ['token' => $token])
        ->assertSessionHas('import_rapport', fn ($r) => $r[0]['importees'] === 1 && count($r[0]['rejets']) === 1);

    $this->assertDatabaseMissing('etudiants', ['matricule' => 'M-b']);
});

it('refuses an agent import into a validated PV', function () {
    $c = createPvContext('imp-lock', 'valide');
    $this->actingAs($c['agent']);
    $token = apercuImport($this, $c, CSV_ENTETE."M-x,Nom,Prenom,15,60,admis\n");

    $this->post(route('pvs.import.confirm'), ['token' => $token])
        ->assertSessionHas('import_rapport', fn ($r) => $r[0]['erreur'] !== null && $r[0]['importees'] === 0);

    $this->assertDatabaseMissing('etudiants', ['matricule' => 'M-x']);
    expect(Resultat::where('pv_id', $c['pv']->id)->count())->toBe(1);
});

it('lets an admin import into a validated PV and logs the override', function () {
    $c = createPvContext('imp-admin', 'valide');
    $this->actingAs($c['admin']);
    $token = apercuImport($this, $c, CSV_ENTETE."M-y,Nom,Prenom,15,60,admis\n");

    $this->post(route('pvs.import.confirm'), ['token' => $token]);

    expect(Resultat::where('pv_id', $c['pv']->id)->count())->toBe(2);
    $this->assertDatabaseHas('evenement_journals', ['action' => 'pv.locked_import_override']);
});

it('forbids the department chief from importing', function () {
    $c = createPvContext('imp-chef');

    $this->actingAs($c['chef'])
        ->post(route('pvs.import.store'), [])
        ->assertForbidden();
});

function updatePvPayload(array $context): array
{
    return [
        'promotion_id' => $context['promotion']->id,
        'date_deliberation' => '2026-06-15',
        'president_jury' => 'Président',
    ];
}

it('allows admin and agent draft updates and refuses the chef role', function () {
    foreach (['admin', 'agent'] as $role) {
        $context = createPvContext($role);

        $this->actingAs($context[$role])
            ->put(route('pvs.update', $context['pv']), updatePvPayload($context))
            ->assertRedirect(route('pvs.show', $context['pv']));
    }

    $context = createPvContext('chef-update');
    $this->actingAs($context['chef'])
        ->put(route('pvs.update', $context['pv']), updatePvPayload($context))
        ->assertForbidden();
});

it('allows only administrators and department chiefs to validate and archive', function () {
    $context = createPvContext('chef-transition');

    $this->actingAs($context['chef'])
        ->post(route('pvs.valider', $context['pv']))
        ->assertRedirect();
    $this->assertDatabaseHas('pvs', ['id' => $context['pv']->id, 'statut' => 'valide']);

    $this->post(route('pvs.archiver', $context['pv']))
        ->assertRedirect();
    $this->assertDatabaseHas('pvs', ['id' => $context['pv']->id, 'statut' => 'archive']);

    $agentContext = createPvContext('agent-transition');
    $this->actingAs($agentContext['agent'])
        ->post(route('pvs.valider', $agentContext['pv']))
        ->assertForbidden();

    $adminContext = createPvContext('admin-transition');
    $this->actingAs($adminContext['admin'])
        ->post(route('pvs.valider', $adminContext['pv']))
        ->assertRedirect();
});

it('rejects invalid status transitions', function () {
    $draft = createPvContext('draft-archive');
    $this->actingAs($draft['chef'])
        ->post(route('pvs.archiver', $draft['pv']))
        ->assertUnprocessable();

    $archived = createPvContext('archive-validate', 'archive');
    $this->actingAs($archived['admin'])
        ->post(route('pvs.valider', $archived['pv']))
        ->assertUnprocessable();
});

it('locks validated PV writes except for logged administrator overrides', function () {
    $context = createPvContext('locked', 'valide');
    $resultats = [
        'resultats' => [[
            'etudiant_id' => $context['etudiant']->id,
            'moyenne' => 14,
            'credits_valides' => 60,
            'decision' => 'admis',
        ]],
    ];

    $this->actingAs($context['agent'])
        ->put(route('pvs.update', $context['pv']), updatePvPayload($context))
        ->assertUnprocessable();
    $this->post(route('pvs.resultats.store', $context['pv']), $resultats)
        ->assertUnprocessable();

    $this->actingAs($context['admin'])
        ->put(route('pvs.update', $context['pv']), updatePvPayload($context))
        ->assertRedirect(route('pvs.show', $context['pv']));
    $this->post(route('pvs.resultats.store', $context['pv']), $resultats)
        ->assertRedirect();

    $this->assertDatabaseHas('evenement_journals', [
        'action' => 'pv.locked_update_override',
        'cible' => $context['pv']->reference,
    ]);
    $this->assertDatabaseHas('evenement_journals', [
        'action' => 'pv.locked_resultats_override',
        'cible' => $context['pv']->reference,
    ]);

});

it('limits PV, student, and detail access to visible departments', function () {
    $own = createPvContext('scope-own');
    $other = createPvContext('scope-other');

    expect(Pv::visiblePar($own['chef'])->pluck('id')->all())->toBe([$own['pv']->id]);
    expect(Etudiant::whereHas(
        'resultats.pv',
        fn ($query) => $query->visiblePar($own['chef']),
    )->pluck('id')->all())->toBe([$own['etudiant']->id]);

    $this->actingAs($own['chef']);
    $this->get(route('pvs.show', $other['pv']))->assertNotFound();
    $this->get(route('etudiants.show', $other['etudiant']))->assertNotFound();

    $this->actingAs($own['chefSansDepartement']);
    expect(Pv::visiblePar($own['chefSansDepartement'])->count())->toBe(0);
    $this->get(route('pvs.show', $own['pv']))->assertNotFound();
});

it('serves private PV files only to users who can see that PV and logs access', function () {
    Storage::fake('local');
    Storage::disk('local')->put('pvs/private.pdf', 'private pdf content');
    $context = createPvContext('private-file');
    $context['pv']->update(['fichier_path' => 'pvs/private.pdf']);

    $this->actingAs($context['chef'])
        ->get(route('pvs.fichier', $context['pv']))
        ->assertOk()
        ->assertHeader('content-disposition', 'inline; filename=private.pdf');

    $this->assertDatabaseHas('evenement_journals', [
        'action' => 'pv.scan_consulte',
        'cible' => $context['pv']->reference,
    ]);

    $other = createPvContext('private-hidden');
    $this->get(route('pvs.fichier', $other['pv']))->assertNotFound();
    Storage::disk('local')->delete('pvs/private.pdf');
});
it('creates the promotion and the PV of a new class on import', function () {
    $c = createPvContext('imp-classe');
    $this->actingAs($c['agent']);
    $token = apercuImport($this, $c, CSV_ENTETE."M-c1,Nom,Prenom,14,60,admis\n", 'B');

    $this->post(route('pvs.import.confirm'), ['token' => $token])
        ->assertRedirect(route('pvs.import'));

    $promotionB = Promotion::where(['filiere_id' => $c['filiere']->id, 'classe' => 'B'])->firstOrFail();
    expect($promotionB->pv->reference)->toBe('F-imp-classe1-B-Année imp-classe')
        ->and($promotionB->pv->resultats()->count())->toBe(1)
        ->and($promotionB->id)->not->toBe($c['promotion']->id);
});

it('creates the classes of a filiere and level in one go', function () {
    $c = createPvContext('ref-classes');

    $this->actingAs($c['admin'])->post(route('referentiels.store', 'classes'), [
        'annee_universitaire_id' => $c['annee']->id,
        'filiere_id' => $c['filiere']->id,
        'niveau_id' => $c['niveau']->id,
        'nombre' => 3,
    ])->assertRedirect();

    expect(Promotion::where('filiere_id', $c['filiere']->id)->orderBy('classe')->pluck('classe')->all())
        ->toBe(['A', 'B', 'C']);

    $this->get(route('referentiels.index'))
        ->assertOk()
        ->assertSee('Ajouter des classes');
});

it('refuses to delete a class that has a PV, but deletes an empty one', function () {
    $c = createPvContext('ref-suppr');
    $vide = Promotion::create([
        'annee_universitaire_id' => $c['annee']->id,
        'filiere_id' => $c['filiere']->id,
        'niveau_id' => $c['niveau']->id,
        'classe' => 'B',
    ]);

    $this->actingAs($c['admin']);
    $this->delete(route('referentiels.destroy', ['classes', $c['promotion']->id]))->assertRedirect();
    $this->assertDatabaseHas('promotions', ['id' => $c['promotion']->id]);

    $this->delete(route('referentiels.destroy', ['classes', $vide->id]))->assertRedirect();
    $this->assertDatabaseMissing('promotions', ['id' => $vide->id]);
});

it('copies the classes of one year to another', function () {
    $c = createPvContext('ref-copie');
    $nouvelle = AnneeUniversitaire::create(['libelle' => 'Année copie', 'courante' => false]);

    $this->actingAs($c['admin'])->post(route('referentiels.classes.copier'), [
        'source_id' => $c['annee']->id,
        'cible_id' => $nouvelle->id,
    ])->assertRedirect();

    $this->assertDatabaseHas('promotions', [
        'annee_universitaire_id' => $nouvelle->id,
        'filiere_id' => $c['filiere']->id,
        'niveau_id' => $c['niveau']->id,
        'classe' => 'A',
    ]);
});

it('limits missing class listings to the department chief department', function () {
    $c = createPvContext('missing-own');
    $other = createPvContext('missing-other');

    Promotion::create([
        'annee_universitaire_id' => $c['annee']->id,
        'filiere_id' => $c['filiere']->id,
        'niveau_id' => $c['niveau']->id,
        'classe' => 'B',
    ]);
    Promotion::create([
        'annee_universitaire_id' => $c['annee']->id,
        'filiere_id' => $other['filiere']->id,
        'niveau_id' => $other['niveau']->id,
        'classe' => 'C',
    ]);

    $this->actingAs($c['chef'])
        ->get(route('pvs.manquants', ['annee_id' => $c['annee']->id]))
        ->assertOk()
        ->assertSee($c['filiere']->code)
        ->assertDontSee($other['filiere']->code);
});

it('allows the administrator, school clerk, and department chief to view missing PVs', function () {
    $c = createPvContext('missing-roles');

    foreach (['admin', 'agent', 'chef'] as $role) {
        $this->actingAs($c[$role])
            ->get(route('pvs.manquants'))
            ->assertOk();
    }

    $this->actingAs($c['admin'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Classes sans PV (0)')
        ->assertSee('PV sans scan (1)');
});

it('exports PV results as Excel and records the export', function () {
    $c = createPvContext('export-resultats');

    $response = $this->actingAs($c['admin'])
        ->get(route('pvs.resultats.export', [$c['pv'], 'xlsx']));

    $response->assertOk()
        ->assertStreamed()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $temporaryPath = tempnam(sys_get_temp_dir(), 'pv-resultats-');
    $this->assertNotFalse($temporaryPath);

    try {
        file_put_contents($temporaryPath, $response->streamedContent());
        $workbook = IOFactory::load($temporaryPath);
        $sheet = $workbook->getActiveSheet();
        $matricule = $sheet->getCell('A13');
        expect($sheet->getCell('A1')->getValue())->toBe('BROUILLON')
            ->and($matricule->getValue())->toBe('M-export-resultats')
            ->and($matricule->getDataType())->toBe(DataType::TYPE_STRING);
        $workbook->disconnectWorksheets();
    } finally {
        unlink($temporaryPath);
    }

    $this->assertDatabaseHas('evenement_journals', [
        'action' => 'pv.exporte',
        'cible' => $c['pv']->reference,
    ]);
});

it('exports PV results as PDF', function () {
    $c = createPvContext('export-pdf');

    $this->actingAs($c['admin'])
        ->get(route('pvs.resultats.export', [$c['pv'], 'pdf']))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('exports success statistics for authorized roles', function () {
    $c = createPvContext('export-statistiques');

    $response = $this->actingAs($c['admin'])
        ->get(route('statistiques.export'));

    $response->assertOk()
        ->assertStreamed()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $this->assertDatabaseHas('evenement_journals', [
        'action' => 'pv.exporte',
        'cible' => 'liste',
    ]);
});

it('hides results exports from a department chief outside their scope', function () {
    $own = createPvContext('export-scope-own');
    $other = createPvContext('export-scope-other');

    $this->actingAs($own['chef'])
        ->get(route('pvs.resultats.export', [$other['pv'], 'xlsx']))
        ->assertNotFound();
});

it('exports only PVs matching the class filter', function () {
    $c = createPvContext('export-filtre');
    $promotionB = Promotion::create([
        'annee_universitaire_id' => $c['annee']->id,
        'filiere_id' => $c['filiere']->id,
        'niveau_id' => $c['niveau']->id,
        'classe' => 'B',
    ]);
    Pv::create([
        'promotion_id' => $promotionB->id,
        'reference' => $promotionB->referencePv(),
        'statut' => 'brouillon',
        'cree_par' => $c['agent']->id,
    ]);

    $response = $this->actingAs($c['admin'])
        ->get(route('pvs.export', ['format' => 'xlsx', 'classe' => 'B']));

    $response->assertOk()
        ->assertStreamed()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $temporaryPath = tempnam(sys_get_temp_dir(), 'pv-export-');
    $this->assertNotFalse($temporaryPath);

    try {
        file_put_contents($temporaryPath, $response->streamedContent());
        $workbook = IOFactory::load($temporaryPath);
        $rows = $workbook->getActiveSheet()->toArray();
        $workbook->disconnectWorksheets();
    } finally {
        unlink($temporaryPath);
    }

    expect(array_column(array_slice($rows, 1), 3))->toBe(['B']);
});
