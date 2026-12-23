<?php

use App\Models\BalanceImport;
use App\Models\BalanceLine;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Campaign\CampaignCreationService;
use Illuminate\Support\Carbon;

function createImportedLine(Entity $entity, string $period, User $user, string $accountCode, ?int $supplierId, int $signedBalance, ?Carbon $importedAt = null): BalanceLine
{
    $import = BalanceImport::factory()->create([
        'entity_id' => $entity->id,
        'period' => $period,
        'imported_by' => $user->id,
        'imported_at' => $importedAt ?? now(),
    ]);

    return BalanceLine::factory()->create([
        'import_id' => $import->id,
        'account_code' => $accountCode,
        'supplier_id' => $supplierId,
        'signed_balance' => $signedBalance,
    ]);
}

it('crée une campagne avec les paramètres fournis', function () {
    $user = User::factory()->create();

    $result = app(CampaignCreationService::class)->create(
        period: '2025-12',
        cutoffDate: Carbon::parse('2025-12-31'),
        dueDate: Carbon::parse('2026-01-15'),
        toleranceCents: 5,
    );

    expect($result->campaign->period)->toBe('2025-12')
        ->and($result->campaign->cutoff_date->toDateString())->toBe('2025-12-31')
        ->and($result->campaign->due_date->toDateString())->toBe('2026-01-15')
        ->and($result->campaign->tolerance_cents)->toBe(5)
        ->and($result->campaign->status)->toBe('draft');
});

it('regroupe les entités d\'un même fournisseur sous une seule demande (un seul token)', function () {
    $entityA = Entity::factory()->create(['name' => 'ECOGWADA']);
    $entityB = Entity::factory()->create(['name' => 'AUTRE ENTITE']);
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    $user = User::factory()->create();

    createImportedLine($entityA, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);
    createImportedLine($entityB, '2025-12', $user, '401MCI000001', $supplier->id, 10000);

    $result = app(CampaignCreationService::class)->create('2025-12', Carbon::parse('2025-12-31'), Carbon::parse('2026-01-15'), 5);

    $requests = $result->campaign->requests;

    expect($requests)->toHaveCount(1)
        ->and($requests->first()->supplier_id)->toBe($supplier->id)
        ->and($requests->first()->lines)->toHaveCount(2);
});

it('fige le solde comptable dans le snapshot (une réimportation ne modifie pas la campagne)', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();

    $line = createImportedLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $result = app(CampaignCreationService::class)->create('2025-12', Carbon::parse('2025-12-31'), Carbon::parse('2026-01-15'), 5);

    $circularizationLine = $result->campaign->requests->first()->lines->first();
    expect($circularizationLine->book_balance_snapshot)->toBe(15253695);

    // Une réimportation modifie la ligne source...
    $line->update(['signed_balance' => 99999999]);

    // ...mais le snapshot déjà créé reste inchangé.
    expect($circularizationLine->fresh()->book_balance_snapshot)->toBe(15253695);
});

it('exclut les comptes non affectés (file "à affecter")', function () {
    $entity = Entity::factory()->create();
    $user = User::factory()->create();

    createImportedLine($entity, '2025-12', $user, '401INCONNU', null, 50000);

    $result = app(CampaignCreationService::class)->create('2025-12', Carbon::parse('2025-12-31'), Carbon::parse('2026-01-15'), 5);

    expect($result->campaign->requests)->toHaveCount(0);
});

it('exclut les soldes à zéro', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();

    createImportedLine($entity, '2025-12', $user, '401ZERO', $supplier->id, 0);

    $result = app(CampaignCreationService::class)->create('2025-12', Carbon::parse('2025-12-31'), Carbon::parse('2026-01-15'), 5);

    expect($result->campaign->requests)->toHaveCount(0);
});

it('ignore les lignes d\'une autre période', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();

    createImportedLine($entity, '2025-11', $user, '401AUTRE', $supplier->id, 10000);

    $result = app(CampaignCreationService::class)->create('2025-12', Carbon::parse('2025-12-31'), Carbon::parse('2026-01-15'), 5);

    expect($result->campaign->requests)->toHaveCount(0);
});

it('limite la campagne aux fournisseurs sélectionnés (lancement unitaire ou lot), pas à toute la période', function () {
    $entity = Entity::factory()->create();
    $supplierA = Supplier::factory()->create(['unified_name' => 'A']);
    $supplierB = Supplier::factory()->create(['unified_name' => 'B']);
    $user = User::factory()->create();

    createImportedLine($entity, '2025-12', $user, '401A00000000', $supplierA->id, 10000);
    createImportedLine($entity, '2025-12', $user, '401B00000000', $supplierB->id, 20000);

    $result = app(CampaignCreationService::class)->create(
        '2025-12', Carbon::parse('2025-12-31'), Carbon::parse('2026-01-15'), 0, [$supplierA->id]
    );

    expect($result->campaign->requests)->toHaveCount(1)
        ->and($result->campaign->requests->first()->supplier_id)->toBe($supplierA->id);
});

it('accepte des supplier_ids en chaînes, comme soumis par un formulaire HTTP', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    $user = User::factory()->create();

    createImportedLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 10000);

    $preview = app(CampaignCreationService::class)->preview('2025-12', [(string) $supplier->id]);

    expect($preview)->toHaveCount(1)
        ->and($preview->first()['supplier']->id)->toBe($supplier->id);
});

it('ne marque "déjà une campagne" que le fournisseur réellement inclus dans la campagne lancée', function () {
    $entity = Entity::factory()->create();
    $supplierA = Supplier::factory()->create(['unified_name' => 'A']);
    $supplierB = Supplier::factory()->create(['unified_name' => 'B']);
    $user = User::factory()->create();

    createImportedLine($entity, '2025-12', $user, '401A00000000', $supplierA->id, 10000);
    createImportedLine($entity, '2025-12', $user, '401B00000000', $supplierB->id, 20000);

    app(CampaignCreationService::class)->create(
        '2025-12', Carbon::parse('2025-12-31'), Carbon::parse('2026-01-15'), 0, [$supplierA->id]
    );

    $rows = app(CampaignCreationService::class)->supplierEligibilityRows()->keyBy('supplier_id');

    expect($rows[$supplierA->id]['campaign'])->not->toBeNull()
        ->and($rows[$supplierB->id]['campaign'])->toBeNull();
});

it('n\'affiche plus une ligne dont le mail d\'invitation a déjà été envoyé', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();

    $sentLine = createImportedLine($entity, '2025-12', $user, '401SENT00000', $supplier->id, 10000);
    createImportedLine($entity, '2025-12', $user, '401PENDING000', $supplier->id, 20000);

    $result = app(CampaignCreationService::class)->createForLines(
        lineIds: [$sentLine->id],
        cutoffDate: Carbon::parse('2025-12-31'),
        dueDate: Carbon::parse('2026-01-15'),
        toleranceCents: 0,
    );

    // Simule un envoi réussi (CampaignInvitationService::sendForCampaign),
    // sans dépendre de Mail/Resend dans ce test de service.
    $result->campaign->requests->first()->lines()->update(['status' => 'ENVOYE']);

    $rows = app(CampaignCreationService::class)->supplierEligibilityRows();

    expect($rows->pluck('line_id')->all())->not->toContain($sentLine->id);
});

it('garde visible une ligne dont la campagne a été créée mais le mail jamais envoyé', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();

    $line = createImportedLine($entity, '2025-12', $user, '401DRAFT00000', $supplier->id, 10000);

    app(CampaignCreationService::class)->createForLines(
        lineIds: [$line->id],
        cutoffDate: Carbon::parse('2025-12-31'),
        dueDate: Carbon::parse('2026-01-15'),
        toleranceCents: 0,
    );

    $rows = app(CampaignCreationService::class)->supplierEligibilityRows();

    expect($rows->pluck('line_id')->all())->toContain($line->id);
});

it('classe les périodes par date d\'import, pas par mois de la période', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();

    // 2025-10 importé aujourd'hui : doit passer devant 2025-12 importé il y
    // a une semaine, même si "2025-12" est alphabétiquement après "2025-10".
    createImportedLine($entity, '2025-12', $user, '401OLD000000', $supplier->id, 10000, now()->subWeek());
    createImportedLine($entity, '2025-10', $user, '401NEW000000', $supplier->id, 20000, now());

    $rows = app(CampaignCreationService::class)->supplierEligibilityRows();

    expect($rows->pluck('period')->unique()->values()->all())->toBe(['2025-10', '2025-12']);
});

it('classe les fournisseurs d\'une même période par date d\'import, pas par ordre alphabétique', function () {
    $entity = Entity::factory()->create();
    $supplierA = Supplier::factory()->create(['unified_name' => 'access2mobile']);
    $supplierB = Supplier::factory()->create(['unified_name' => 'action d']);
    $user = User::factory()->create();

    // "access2mobile" importé il y a une semaine, "action d" importé à
    // l'instant : "action d" doit remonter devant malgré l'ordre alphabétique.
    createImportedLine($entity, '2026-11', $user, '401ACC000000', $supplierA->id, 10000, now()->subWeek());
    createImportedLine($entity, '2026-11', $user, '401ACT000000', $supplierB->id, 20000, now());

    $rows = app(CampaignCreationService::class)->supplierEligibilityRows();

    expect($rows->pluck('supplier_name')->values()->all())->toBe(['action d', 'access2mobile']);
});

it('mélange plusieurs périodes dans une même campagne, chaque fournisseur gardant sa propre période et son propre solde', function () {
    $entity = Entity::factory()->create();
    $supplierA = Supplier::factory()->create(['unified_name' => 'A']);
    $supplierB = Supplier::factory()->create(['unified_name' => 'B']);
    $user = User::factory()->create();

    $lineA = createImportedLine($entity, '2025-11', $user, '401A00000000', $supplierA->id, 10000);
    $lineB = createImportedLine($entity, '2025-12', $user, '401B00000000', $supplierB->id, 20000);

    $result = app(CampaignCreationService::class)->createForLines(
        lineIds: [$lineA->id, $lineB->id],
        cutoffDate: Carbon::parse('2025-12-31'),
        dueDate: Carbon::parse('2026-01-15'),
        toleranceCents: 0,
    );

    $requestsBySupplier = $result->campaign->requests->keyBy('supplier_id');

    // La colonne représentative campaigns.period (NOT NULL, pas de
    // doctrine/dbal pour la rendre nullable) prend la plus récente...
    expect($result->campaign->period)->toBe('2025-12')
        // ...mais chaque demande garde sa propre période, source de vérité.
        ->and($requestsBySupplier[$supplierA->id]->period)->toBe('2025-11')
        ->and($requestsBySupplier[$supplierB->id]->period)->toBe('2025-12')
        ->and($requestsBySupplier[$supplierA->id]->lines->first()->book_balance_snapshot)->toBe(10000)
        ->and($requestsBySupplier[$supplierB->id]->lines->first()->book_balance_snapshot)->toBe(20000);
});

it('prévisualise un lot mélangeant plusieurs périodes, chaque ligne portant sa propre période', function () {
    $entity = Entity::factory()->create();
    $supplierA = Supplier::factory()->create(['unified_name' => 'A']);
    $supplierB = Supplier::factory()->create(['unified_name' => 'B']);
    $user = User::factory()->create();

    $lineA = createImportedLine($entity, '2025-11', $user, '401A00000000', $supplierA->id, 10000);
    $lineB = createImportedLine($entity, '2025-12', $user, '401B00000000', $supplierB->id, 20000);

    $preview = app(CampaignCreationService::class)->previewForLines([$lineA->id, $lineB->id])
        ->keyBy(fn ($row) => $row['supplier']->id);

    expect($preview[$supplierA->id]['period'])->toBe('2025-11')
        ->and($preview[$supplierB->id]['period'])->toBe('2025-12');
});

it('prévisualise un même fournisseur sélectionné deux fois sous deux périodes différentes, sans en écraser une', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'Frank']);
    $user = User::factory()->create();

    $lineA = createImportedLine($entity, '2025-11', $user, '401FRANK0000', $supplier->id, 10000);
    $lineB = createImportedLine($entity, '2025-12', $user, '401FRANK0001', $supplier->id, 20000);

    $preview = app(CampaignCreationService::class)->previewForLines([$lineA->id, $lineB->id]);

    expect($preview)->toHaveCount(2)
        ->and($preview->pluck('period')->sort()->values()->all())->toBe(['2025-11', '2025-12']);
});

it('crée une campagne pour un même fournisseur sélectionné deux fois sous deux périodes différentes', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'Frank']);
    $user = User::factory()->create();

    $lineA = createImportedLine($entity, '2025-11', $user, '401FRANK0000', $supplier->id, 10000);
    $lineB = createImportedLine($entity, '2025-12', $user, '401FRANK0001', $supplier->id, 20000);

    $result = app(CampaignCreationService::class)->createForLines(
        lineIds: [$lineA->id, $lineB->id],
        cutoffDate: Carbon::parse('2025-12-31'),
        dueDate: Carbon::parse('2026-01-15'),
        toleranceCents: 0,
    );

    expect($result->campaign->requests)->toHaveCount(2)
        ->and($result->campaign->requests->pluck('period')->sort()->values()->all())->toBe(['2025-11', '2025-12']);
});

it('génère un token haché unique par demande, et retourne le token en clair pour l\'envoi', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();

    createImportedLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $result = app(CampaignCreationService::class)->create('2025-12', Carbon::parse('2025-12-31'), Carbon::parse('2026-01-15'), 5);

    $request = $result->campaign->requests->first();
    $plainToken = $result->plainTokensByRequestId[$request->id];

    expect($plainToken)->not->toBeEmpty()
        ->and($request->token_hash)->toBe(hash('sha256', $plainToken));
});
