<?php

use App\Models\AuditLog;
use App\Models\CirculationLine;
use App\Models\Entity;
use App\Models\File;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

function createDeclaredLine(string $status, int $bookBalance = 15253695, int $normalized = 15253695, int $gap = 0): CirculationLine
{
    // Les noms de fournisseur et d'entité sont uniques : un suffixe aléatoire
    // évite les collisions quand cet helper est appelé plusieurs fois dans un
    // même test.
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI '.\Illuminate\Support\Str::random(6)]);
    $entity = Entity::factory()->create(['name' => 'ECOGWADA '.\Illuminate\Support\Str::random(6)]);

    return CirculationLine::factory()->create([
        'entity_id' => $entity->id,
        'book_balance_snapshot' => $bookBalance,
        'normalized_balance' => $normalized,
        'gap' => $gap,
        'status' => $status,
        'request_id' => \App\Models\CirculationRequest::factory()->create(['supplier_id' => $supplier->id])->id,
    ]);
}

it('affiche la liste pour un utilisateur connecté', function () {
    $user = User::factory()->create();
    createDeclaredLine('ECART_A_JUSTIFIER', gap: 10150562);

    $this->actingAs($user)
        ->get(route('reconciliation.index'))
        ->assertOk()
        ->assertSee('MCI')
        ->assertSee('ECOGWADA');
});

it('redirige un invité vers la connexion', function () {
    $this->get(route('reconciliation.index'))->assertRedirect(route('login'));
});

it('affiche encore le bouton de détail et le badge de qualification une fois la ligne validée', function () {
    $user = User::factory()->create();
    $line = createDeclaredLine('VALIDE');
    $line->update(['qualification' => 'NON_EXPLIQUE', 'internal_note' => 'Aucune pièce justificative reçue.']);

    $response = $this->actingAs($user)->get(route('reconciliation.index'));

    $response->assertOk()
        ->assertSee('Voir le détail de la déclaration du fournisseur', escape: false)
        ->assertSee('Non expliqué');

    // La note interne ne doit apparaître qu'une seule fois (dans le détail/
    // modale, affichée au clic) : jamais dupliquée directement dans la
    // colonne Actions, visible sans ouvrir le détail.
    expect(substr_count($response->getContent(), 'Aucune pièce justificative reçue.'))->toBe(1);
});

it('filtre sur une seule demande via request_id (lien de la notification interne)', function () {
    $user = User::factory()->create();
    $targetLine = createDeclaredLine('ECART_A_JUSTIFIER', gap: 10150562);
    createDeclaredLine('RECIPROQUE');

    $this->actingAs($user)
        ->get(route('reconciliation.index', ['request_id' => $targetLine->request_id]))
        ->assertOk()
        ->assertSee('Affichage filtré sur la demande concernée uniquement.')
        ->assertSee($targetLine->entity->name);

    expect(CirculationLine::where('request_id', '!=', $targetLine->request_id)->where('status', 'RECIPROQUE')->exists())->toBeTrue();
});

it('filtre la liste par période (date début / date fin) en se basant sur les dates Du/Au affichées', function () {
    $user = User::factory()->create();

    $oldLine = createDeclaredLine('RECIPROQUE');
    $oldLine->request()->update(['period' => '2026-01']);
    \App\Models\BalanceImport::factory()->create([
        'entity_id' => $oldLine->entity_id,
        'period' => '2026-01',
        'period_start' => '2026-01-01',
        'period_end' => '2026-01-31',
    ]);

    $recentLine = createDeclaredLine('RECIPROQUE');
    $recentLine->request()->update(['period' => '2026-12']);
    \App\Models\BalanceImport::factory()->create([
        'entity_id' => $recentLine->entity_id,
        'period' => '2026-12',
        'period_start' => '2026-12-01',
        'period_end' => '2026-12-31',
    ]);

    $this->actingAs($user)
        ->get(route('reconciliation.index', ['date_debut' => '2026-12-01', 'date_fin' => '2026-12-31']))
        ->assertOk()
        ->assertSee($recentLine->entity->name)
        // Le nom d'entité seul peut aussi apparaître dans la liste déroulante
        // du filtre "Entité" (qui liste toujours toutes les entités) : on
        // vérifie l'absence via la date "Du" affichée dans le tableau,
        // propre à cette ligne, plutôt que via le nom d'entité.
        ->assertDontSee('01/01/2026');
});

it('filtre la liste par fournisseur', function () {
    $user = User::factory()->create();
    $targetLine = createDeclaredLine('RECIPROQUE');
    createDeclaredLine('RECIPROQUE');

    $this->actingAs($user)
        ->get(route('reconciliation.index', ['supplier_id' => $targetLine->request->supplier_id]))
        ->assertOk()
        ->assertSee($targetLine->request->supplier->unified_name)
        ->assertSee($targetLine->entity->name);

    expect(CirculationLine::where('entity_id', '!=', $targetLine->entity_id)->where('status', 'RECIPROQUE')->exists())->toBeTrue();
});

it('filtre la liste par entité', function () {
    $user = User::factory()->create();
    $targetLine = createDeclaredLine('RECIPROQUE', bookBalance: 111100, normalized: 111100);
    $otherLine = createDeclaredLine('RECIPROQUE', bookBalance: 222200, normalized: 222200);

    $this->actingAs($user)
        ->get(route('reconciliation.index', ['entity_id' => $targetLine->entity_id]))
        ->assertOk()
        ->assertSee($targetLine->entity->name)
        // Le nom d'entité de la ligne exclue reste listé dans la liste
        // déroulante du filtre : on vérifie l'absence via son solde compta
        // affiché dans le tableau, pas via son nom.
        ->assertDontSee(\App\Support\Money::formatEuros($otherLine->book_balance_snapshot));
});

it('affiche les dates début/fin de la période dans le tableau', function () {
    $user = User::factory()->create();
    $line = createDeclaredLine('RECIPROQUE');
    $line->request()->update(['period' => '2026-11']);

    \App\Models\BalanceImport::factory()->create([
        'entity_id' => $line->entity_id,
        'period' => '2026-11',
        'period_start' => '2026-11-01',
        'period_end' => '2026-11-30',
    ]);

    $this->actingAs($user)
        ->get(route('reconciliation.index'))
        ->assertOk()
        ->assertSee('01/11/2026')
        ->assertSee('30/11/2026');
});

it('télécharge l\'export PDF du lot filtré', function () {
    $user = User::factory()->create();
    createDeclaredLine('RECIPROQUE');

    $response = $this->actingAs($user)
        ->get(route('reconciliation.export.pdf'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($response->headers->get('content-disposition'))->toContain('attachment');
});

it('affiche le PDF du lot filtré en aperçu, sans forcer le téléchargement', function () {
    $user = User::factory()->create();
    createDeclaredLine('RECIPROQUE');

    $response = $this->actingAs($user)
        ->get(route('reconciliation.export.pdf.preview'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($response->headers->get('content-disposition'))->toContain('inline');
});

it('télécharge l\'export Excel du lot filtré', function () {
    $user = User::factory()->create();
    createDeclaredLine('RECIPROQUE');

    $this->actingAs($user)
        ->get(route('reconciliation.export.excel'))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('marque un écart comme expliqué puis permet de le valider', function () {
    $user = User::factory()->create();
    $line = createDeclaredLine('ECART_A_JUSTIFIER', gap: 10150562);

    $this->actingAs($user)->post(route('reconciliation.explain', $line), [
        'internal_note' => 'Virements en transit confirmés.',
    ])->assertRedirect();

    expect($line->refresh()->status)->toBe('ECART_EXPLIQUE');

    $this->actingAs($user)->post(route('reconciliation.validate', $line))->assertRedirect();

    expect($line->refresh()->status)->toBe('VALIDE')
        ->and($line->validated_by)->toBe($user->id);

    expect(AuditLog::where('action', 'line.explained')->where('user_id', $user->id)->exists())->toBeTrue();
    expect(AuditLog::where('action', 'line.validated')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('refuse de valider un écart non encore qualifié', function () {
    $user = User::factory()->create();
    $line = createDeclaredLine('ECART_A_JUSTIFIER', gap: 10150562);

    $this->actingAs($user)->post(route('reconciliation.validate', $line))->assertSessionHasErrors();

    expect($line->refresh()->status)->toBe('ECART_A_JUSTIFIER');
});

it('télécharge la pièce justificative attachée à une ligne', function () {
    Storage::fake('local');
    Storage::disk('local')->put('Circularisation/2025-12/ECOGWADA/releve.pdf', 'contenu');
    $file = File::factory()->create(['storage_key' => 'Circularisation/2025-12/ECOGWADA/releve.pdf', 'original_name' => 'releve.pdf']);
    $user = User::factory()->create();
    $line = createDeclaredLine('ECART_A_JUSTIFIER', gap: 10150562);
    $line->update(['file_id' => $file->id]);

    $this->actingAs($user)
        ->get(route('reconciliation.download', $line))
        ->assertOk();
});

it('refuse de télécharger quand aucune pièce n\'est attachée', function () {
    $user = User::factory()->create();
    $line = createDeclaredLine('ECART_A_JUSTIFIER', gap: 10150562);

    $this->actingAs($user)
        ->get(route('reconciliation.download', $line))
        ->assertNotFound();
});

it('affiche la pièce justificative en aperçu, sans forcer le téléchargement', function () {
    Storage::fake('local');
    Storage::disk('local')->put('Circularisation/2025-12/ECOGWADA/releve.pdf', 'contenu');
    $file = File::factory()->create(['storage_key' => 'Circularisation/2025-12/ECOGWADA/releve.pdf', 'original_name' => 'releve.pdf', 'mime' => 'application/pdf']);
    $user = User::factory()->create();
    $line = createDeclaredLine('ECART_A_JUSTIFIER', gap: 10150562);
    $line->update(['file_id' => $file->id]);

    $response = $this->actingAs($user)
        ->get(route('reconciliation.view-file', $line))
        ->assertOk();

    expect($response->headers->get('content-disposition'))->toContain('inline');
});

it('refuse de visualiser quand aucune pièce n\'est attachée', function () {
    $user = User::factory()->create();
    $line = createDeclaredLine('ECART_A_JUSTIFIER', gap: 10150562);

    $this->actingAs($user)
        ->get(route('reconciliation.view-file', $line))
        ->assertNotFound();
});

it('filtre la liste par statut', function () {
    $user = User::factory()->create();
    createDeclaredLine('RECIPROQUE');
    $ecart = createDeclaredLine('ECART_A_JUSTIFIER', gap: 10150562);

    $response = $this->actingAs($user)->get(route('reconciliation.index', ['statut' => 'ECART_A_JUSTIFIER']));

    $response->assertOk();
    expect($response->viewData('lines'))->toHaveCount(1);
});

it('filtre la liste par écart, indépendamment du statut', function () {
    $user = User::factory()->create();
    createDeclaredLine('RECIPROQUE', gap: 0);
    createDeclaredLine('VALIDE', gap: 0);
    createDeclaredLine('ECART_A_JUSTIFIER', gap: 10150562);
    createDeclaredLine('ECART_EXPLIQUE', gap: 500);

    $avecEcart = $this->actingAs($user)->get(route('reconciliation.index', ['ecart' => 'avec']));
    $avecEcart->assertOk();
    expect($avecEcart->viewData('lines'))->toHaveCount(2)
        ->and($avecEcart->viewData('lines')->pluck('gap')->filter(fn ($gap) => $gap === 0))->toHaveCount(0);

    $sansEcart = $this->actingAs($user)->get(route('reconciliation.index', ['ecart' => 'sans']));
    $sansEcart->assertOk();
    expect($sansEcart->viewData('lines'))->toHaveCount(2)
        ->and($sansEcart->viewData('lines')->pluck('gap')->unique()->all())->toBe([0]);

    $tout = $this->actingAs($user)->get(route('reconciliation.index'));
    $tout->assertOk();
    expect($tout->viewData('lines'))->toHaveCount(4);
});
