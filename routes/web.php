<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\BalanceImportController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LineConversationController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReconciliationController;
use App\Http\Controllers\ReferentialController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/referentiel', [ReferentialController::class, 'index'])->name('referentiel.index');
    Route::post('/referentiel/entites', [ReferentialController::class, 'storeEntity'])->name('referentiel.entities.store');
    Route::put('/referentiel/entites/{entity}', [ReferentialController::class, 'updateEntity'])->name('referentiel.entities.update');
    Route::delete('/referentiel/entites/{entity}', [ReferentialController::class, 'destroyEntity'])->name('referentiel.entities.destroy');
    Route::post('/referentiel/fournisseurs', [ReferentialController::class, 'storeSupplier'])->name('referentiel.suppliers.store');
    Route::get('/referentiel/fournisseurs/siret-check', [ReferentialController::class, 'checkSiret'])->name('referentiel.suppliers.siret-check');
    Route::get('/referentiel/fournisseurs/nom-check', [ReferentialController::class, 'checkUnifiedName'])->name('referentiel.suppliers.name-check');
    Route::put('/referentiel/fournisseurs/{supplier}', [ReferentialController::class, 'updateSupplier'])->name('referentiel.suppliers.update');
    Route::delete('/referentiel/fournisseurs/{supplier}', [ReferentialController::class, 'destroySupplier'])->name('referentiel.suppliers.destroy');
    Route::post('/referentiel/fournisseurs/import', [ReferentialController::class, 'importSuppliers'])->name('referentiel.suppliers.import');
    Route::post('/referentiel/cc-par-defaut', [ReferentialController::class, 'storeDefaultCcEmail'])->name('referentiel.default-cc-emails.store');
    Route::delete('/referentiel/cc-par-defaut/{defaultCcEmail}', [ReferentialController::class, 'destroyDefaultCcEmail'])->name('referentiel.default-cc-emails.destroy');

    Route::get('/balances/import', [BalanceImportController::class, 'create'])->name('balances.create');
    Route::post('/balances/manuel', [BalanceImportController::class, 'storeManual'])->name('balances.manual.store');
    Route::post('/balances/import-multi/apercu', [BalanceImportController::class, 'previewMultiSupplierFile'])->name('balances.import.multi.preview');
    Route::post('/balances/import-multi/confirmer', [BalanceImportController::class, 'confirmMultiSupplierFile'])->name('balances.import.multi.confirm');
    Route::put('/balances/lignes/{balanceLine}', [BalanceImportController::class, 'updateLine'])->name('balances.lines.update');
    Route::delete('/balances/lignes/{balanceLine}', [BalanceImportController::class, 'destroyLine'])->name('balances.lines.destroy');
    Route::put('/balances/imports/{balanceImport}/periode', [BalanceImportController::class, 'updatePeriod'])->name('balances.imports.update-period');


    Route::get('/campagnes', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/campagnes/creer', [CampaignController::class, 'create'])->name('campaigns.create');
    // GET+POST : GET permet au refresh/retour navigateur de recalculer la
    // même prévisualisation depuis l'URL (line_ids/cutoff_date en query),
    // sans rien persister ; POST reste géré pour le formulaire existant.
    Route::match(['GET', 'POST'], '/campagnes/previsualiser', [CampaignController::class, 'preview'])->name('campaigns.preview');
    Route::post('/campagnes', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/campagnes/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::get('/demandes/{circulationRequest}/relancer/previsualiser', [CampaignController::class, 'remindPreview'])->name('campaigns.remind.preview');
    Route::post('/demandes/{circulationRequest}/relancer', [CampaignController::class, 'remind'])->name('campaigns.remind');
    Route::get('/campagnes/{campaign}/export/pdf', [CampaignController::class, 'exportPdf'])->name('campaigns.export.pdf');
    Route::get('/campagnes/{campaign}/export/excel', [CampaignController::class, 'exportExcel'])->name('campaigns.export.excel');

    Route::get('/rapprochement', [ReconciliationController::class, 'index'])->name('reconciliation.index');
    Route::get('/rapprochement/export/pdf', [ReconciliationController::class, 'exportPdf'])->name('reconciliation.export.pdf');
    Route::get('/rapprochement/export/pdf/apercu', [ReconciliationController::class, 'previewPdf'])->name('reconciliation.export.pdf.preview');
    Route::get('/rapprochement/export/excel', [ReconciliationController::class, 'exportExcel'])->name('reconciliation.export.excel');
    Route::post('/rapprochement/{line}/expliquer', [ReconciliationController::class, 'explain'])->name('reconciliation.explain');
    Route::post('/rapprochement/{line}/non-explique', [ReconciliationController::class, 'unexplain'])->name('reconciliation.unexplain');
    Route::post('/rapprochement/{line}/valider', [ReconciliationController::class, 'validateLine'])->name('reconciliation.validate');
    Route::get('/rapprochement/{line}/piece', [ReconciliationController::class, 'downloadFile'])->name('reconciliation.download');
    Route::get('/rapprochement/{line}/piece/apercu', [ReconciliationController::class, 'viewFile'])->name('reconciliation.view-file');
    Route::get('/rapprochement/{line}/mail/previsualiser', [ReconciliationController::class, 'messageCompose'])->name('reconciliation.message.compose');
    Route::post('/rapprochement/{line}/mail', [ReconciliationController::class, 'sendMessage'])->name('reconciliation.message.send');
    Route::get('/rapprochement/pieces/{attachment}', [ReconciliationController::class, 'downloadMessageAttachment'])->name('reconciliation.message.attachment.download');

    Route::get('/compte-en-attente', function () {
        return auth()->user()->active
            ? redirect()->route('dashboard')
            : view('auth.account-pending');
    })->name('account.pending');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

    Route::get('/utilisateurs', [UserManagementController::class, 'index'])->name('users.index');
    Route::patch('/utilisateurs/{user}/activer', [UserManagementController::class, 'activate'])->name('users.activate');
    Route::patch('/utilisateurs/{user}/desactiver', [UserManagementController::class, 'deactivate'])->name('users.deactivate');
    Route::patch('/utilisateurs/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.update-role');
});

// Portail public fournisseur : pas d'authentification, mais limité en débit
// (CLAUDE.md §13) pour limiter le bruteforce du token.
Route::middleware('throttle:20,1')->group(function () {
    Route::get('/portail/{token}', [PortalController::class, 'show'])->name('portal.show');
    Route::post('/portail/{token}', [PortalController::class, 'store'])->name('portal.store');

    Route::get('/conversation/{token}', [LineConversationController::class, 'show'])->name('line-conversation.show');
    Route::post('/conversation/{token}', [LineConversationController::class, 'store'])->name('line-conversation.store');
    Route::get('/conversation/{token}/pieces/{attachment}', [LineConversationController::class, 'downloadAttachment'])->name('line-conversation.attachment.download');
});

require __DIR__.'/auth.php';
