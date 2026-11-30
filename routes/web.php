<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EtudiantController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PvController;
use App\Http\Controllers\ReferentielController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UtilisateurController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('auth.login'))->name('login');
    Route::post('/login', AuthenticatedSessionController::class);
});

// « actif » : un compte suspendu est déconnecté immédiatement, même avec une session ouverte.
Route::middleware(['auth', 'actif'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/statistiques/export', [DashboardController::class, 'exporterStatistiques'])
        ->middleware('role:administrateur,chef_departement')
        ->name('statistiques.export');
    Route::get('/recherche', SearchController::class)->name('recherche');

    // Profil de l'utilisateur connecté
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
    Route::put('/profil/mot-de-passe', [ProfileController::class, 'password'])->name('profil.password');

    // Notifications
    Route::post('/notifications/lues', [NotificationController::class, 'lues'])->name('notifications.lues');

    // Import des résultats (déclaré avant /pvs/{pv})
    Route::controller(ImportController::class)->prefix('pvs/import')->group(function () {
        Route::get('/', 'form')->name('pvs.import');
        Route::post('/', 'apercu')->name('pvs.import.store');
        Route::post('/confirmer', 'confirmer')->name('pvs.import.confirm');
        Route::post('/annuler', 'annuler')->name('pvs.import.cancel');
        Route::get('/modele/{format}', 'modele')->name('pvs.import.modele');
    });

    Route::controller(PvController::class)->prefix('pvs')->name('pvs.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::get('/manquants', 'manquants')->name('manquants');
        Route::post('/', 'store')->name('store');
        Route::get('/export/{format}', 'exporterListe')->name('export');
        Route::get('/{pv}/export/{format}', 'exporterResultats')->name('resultats.export');
        Route::post('/{pv}/ocr', 'ocr')->name('ocr');
        Route::post('/{pv}/ocr/confirmer', 'confirmerOcr')->name('ocr.confirm');
        Route::get('/{pv}', 'show')->name('show');
        Route::get('/{pv}/edit', 'edit')->name('edit');
        Route::put('/{pv}', 'update')->name('update');
        Route::post('/{pv}/valider', 'valider')->name('valider');
        Route::post('/{pv}/archiver', 'archiver')->name('archiver');
        Route::get('/{pv}/fichier', 'fichier')->name('fichier');
        Route::post('/{pv}/resultats', 'storeResultats')->name('resultats.store');
        Route::post('/{pv}/resultat', 'addResultat')->name('resultat.add');
    });

    Route::controller(EtudiantController::class)->prefix('etudiants')->name('etudiants.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{etudiant}', 'show')->name('show');
    });

    Route::controller(ReferentielController::class)->prefix('referentiels')->name('referentiels.')
        ->middleware('role:administrateur')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/annees/{annee}/courante', 'definirCourante')->name('courante');
            Route::post('/classes/copier', 'copierClasses')->name('classes.copier');
            Route::post('/{type}', 'store')->name('store');
            Route::delete('/{type}/{id}', 'destroy')->name('destroy');
        });

    Route::controller(UtilisateurController::class)->prefix('utilisateurs')->name('utilisateurs.')
        ->middleware('role:administrateur')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{user}/toggle', 'toggle')->name('toggle');
            Route::delete('/{user}', 'destroy')->name('destroy');
        });

    Route::get('/journal', [JournalController::class, 'index'])
        ->middleware('role:administrateur')
        ->name('journal.index');
});
