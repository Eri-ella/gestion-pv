<?php

use App\Models\AnneeUniversitaire;
use App\Models\Departement;
use App\Models\Filiere;
use App\Models\Niveau;
use App\Models\Promotion;
use App\Models\Pv;
use App\Models\Role;
use App\Models\User;
use App\Services\OcrService;
use Illuminate\Support\Facades\Storage;

function createOcrWorkflowContext(string $suffix, string $statut = 'brouillon'): array
{
    $roles = collect(['administrateur', 'agent_scolarite', 'chef_departement'])
        ->mapWithKeys(fn (string $libelle) => [$libelle => Role::firstOrCreate(['libelle' => $libelle])]);
    $departement = Departement::create(['libelle' => 'Département OCR '.$suffix, 'code' => 'DO-'.$suffix]);
    $filiere = Filiere::create([
        'departement_id' => $departement->id,
        'libelle' => 'Filière OCR '.$suffix,
        'code' => 'FO-'.$suffix,
    ]);
    $annee = AnneeUniversitaire::create(['libelle' => 'Année OCR '.$suffix, 'courante' => true]);
    $niveau = Niveau::create(['libelle' => 'Niveau OCR '.$suffix, 'ordre' => 1]);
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
    $pv = Pv::create([
        'promotion_id' => $promotion->id,
        'reference' => $promotion->referencePv(),
        'statut' => $statut,
        'cree_par' => $agent->id,
        'valide_par' => $statut === 'brouillon' ? null : $admin->id,
        'date_validation' => $statut === 'brouillon' ? null : now(),
    ]);

    return compact('admin', 'agent', 'chef', 'pv', 'promotion');
}

function bindAvailableOcrService(string $texte = ''): void
{
    $service = Mockery::mock(OcrService::class);
    $service->shouldReceive('disponible')->andReturn(true);
    if ($texte !== '') {
        $service->shouldReceive('lire')->once()->andReturn($texte);
    }

    app()->instance(OcrService::class, $service);
}

function attachOcrScan(Pv $pv): void
{
    Storage::disk('local')->put('pvs/ocr.jpg', 'image');
    $pv->update(['fichier_path' => 'pvs/ocr.jpg']);
}

function ocrConfirmationPayload(): array
{
    return [
        'lignes' => [[
            'ligne' => 4,
            'matricule' => 'M-OCR1',
            'nom' => 'AGBO',
            'prenoms' => 'Jean',
            'moyenne' => '13,5',
            'credits_valides' => '60',
            'decision' => 'admis',
        ]],
    ];
}

it('previews detected rows using the mocked OCR service', function () {
    Storage::fake('local');
    $c = createOcrWorkflowContext('preview');
    attachOcrScan($c['pv']);
    bindAvailableOcrService("2026001 AGBO Jean 12,5 30 admis\n2026002 Marie Dupont admis");

    $this->actingAs($c['agent'])
        ->post(route('pvs.ocr', $c['pv']))
        ->assertOk()
        ->assertViewIs('pvs.ocr-apercu')
        ->assertSee('2026001')
        ->assertSee('À vérifier')
        ->assertSee('Afficher le texte brut lu sur le scan');

    $this->assertDatabaseHas('evenement_journals', [
        'action' => 'pv.ocr.read',
        'cible' => $c['pv']->reference,
    ]);
});

it('confirms OCR rows through the existing result importer', function () {
    Storage::fake('local');
    $c = createOcrWorkflowContext('confirm');
    attachOcrScan($c['pv']);
    bindAvailableOcrService();

    $this->actingAs($c['agent'])
        ->post(route('pvs.ocr.confirm', $c['pv']), ocrConfirmationPayload())
        ->assertRedirect(route('pvs.show', $c['pv']));

    $this->assertDatabaseHas('etudiants', ['matricule' => 'M-OCR1', 'promotion_id' => $c['promotion']->id]);
    $this->assertDatabaseHas('resultats', [
        'pv_id' => $c['pv']->id,
        'moyenne' => '13.50',
        'credits_valides' => '60.00',
        'decision' => 'admis',
    ]);
    $this->assertDatabaseHas('evenement_journals', [
        'action' => 'pv.results.ocr_imported',
        'cible' => $c['pv']->reference,
    ]);
});

it('forbids department chiefs from both OCR routes', function () {
    $c = createOcrWorkflowContext('chef');

    $this->actingAs($c['chef'])
        ->post(route('pvs.ocr', $c['pv']))
        ->assertForbidden();

    $this->post(route('pvs.ocr.confirm', $c['pv']), ocrConfirmationPayload())
        ->assertForbidden();
});

it('keeps OCR hidden when the feature is disabled', function () {
    config(['ocr.enabled' => false]);
    $c = createOcrWorkflowContext('disabled');

    $this->actingAs($c['admin'])
        ->get(route('pvs.show', $c['pv']))
        ->assertOk()
        ->assertDontSee('Lire le scan (OCR)');
});

it('shows OCR only for an available scan on a draft PV the user may edit', function () {
    Storage::fake('local');
    $draft = createOcrWorkflowContext('button-draft');
    attachOcrScan($draft['pv']);
    $locked = createOcrWorkflowContext('button-locked', 'valide');
    attachOcrScan($locked['pv']);
    bindAvailableOcrService();

    $this->actingAs($draft['agent'])
        ->get(route('pvs.show', $draft['pv']))
        ->assertOk()
        ->assertSee('Lire le scan (OCR)');

    $this->actingAs($locked['agent'])
        ->get(route('pvs.show', $locked['pv']))
        ->assertOk()
        ->assertDontSee('Lire le scan (OCR)');
});

it('allows only administrators to confirm OCR results on locked PVs and logs the override', function () {
    Storage::fake('local');
    $c = createOcrWorkflowContext('locked', 'valide');
    attachOcrScan($c['pv']);
    bindAvailableOcrService();

    $this->actingAs($c['agent'])
        ->post(route('pvs.ocr.confirm', $c['pv']), ocrConfirmationPayload())
        ->assertUnprocessable();
    $this->assertDatabaseMissing('etudiants', ['matricule' => 'M-OCR1']);

    $this->actingAs($c['admin'])
        ->post(route('pvs.ocr.confirm', $c['pv']), ocrConfirmationPayload())
        ->assertRedirect(route('pvs.show', $c['pv']));

    $this->assertDatabaseHas('evenement_journals', [
        'action' => 'pv.locked_import_override',
        'cible' => $c['pv']->reference,
    ]);
});
