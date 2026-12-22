<?php

use App\Models\AccountMapping;
use App\Models\BalanceImport;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BalanceImport\BalanceImportService;

function makeEcogwadaRows(): array
{
    return [
        // Ligne de section à ignorer.
        ['account_code' => '40', 'label' => 'FOURNISSEURS ET COMPTES RATTACHÉS', 'debit_current' => '', 'credit_current' => '', 'debit_previous' => '', 'credit_previous' => ''],
        // Cas réel MCI au 31/12/2025.
        ['account_code' => '401MCI000000', 'label' => 'MCI', 'debit_current' => '0,00', 'credit_current' => '152536,95', 'debit_previous' => '0,00', 'credit_previous' => '0,00'],
        // Doublons Chronopost (même fournisseur, deux comptes ERP).
        ['account_code' => '401100011000', 'label' => 'chronopost', 'debit_current' => '0,00', 'credit_current' => '1200,00', 'debit_previous' => '0,00', 'credit_previous' => '0,00'],
        ['account_code' => '401CHRONOPO', 'label' => 'CHRONOPOST', 'debit_current' => '0,00', 'credit_current' => '300,00', 'debit_previous' => '0,00', 'credit_previous' => '0,00'],
        // Ligne de total à ignorer.
        ['account_code' => '', 'label' => 'TOTAL GÉNÉRAL', 'debit_current' => '', 'credit_current' => '', 'debit_previous' => '', 'credit_previous' => ''],
    ];
}

it('importe les lignes valides et ignore les totaux/sous-totaux', function () {
    $entity = Entity::factory()->create();
    $user = User::factory()->create();

    $import = app(BalanceImportService::class)->import(
        entity: $entity,
        period: '2025-12',
        user: $user,
        filename: 'balance_ecogwada.csv',
        rows: makeEcogwadaRows(),
    );

    expect($import)->toBeInstanceOf(BalanceImport::class)
        ->and($import->lines)->toHaveCount(3)
        ->and($import->lines->pluck('account_code')->all())
        ->toBe(['401MCI000000', '401100011000', '401CHRONOPO']);
});

it('convertit le solde Pennylane en solde signé pour la ligne MCI', function () {
    $entity = Entity::factory()->create();
    $user = User::factory()->create();

    $import = app(BalanceImportService::class)->import(
        entity: $entity,
        period: '2025-12',
        user: $user,
        filename: 'balance_ecogwada.csv',
        rows: makeEcogwadaRows(),
    );

    $mciLine = $import->lines->firstWhere('account_code', '401MCI000000');

    expect($mciLine->signed_balance)->toBe(15253695);
});

it('rattache automatiquement un compte déjà connu au fournisseur du référentiel', function () {
    $entity = Entity::factory()->create();
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);

    AccountMapping::factory()->create([
        'entity_id' => $entity->id,
        'account_code' => '401MCI000000',
        'supplier_id' => $supplier->id,
    ]);

    $import = app(BalanceImportService::class)->import(
        entity: $entity,
        period: '2025-12',
        user: $user,
        filename: 'balance_ecogwada.csv',
        rows: makeEcogwadaRows(),
    );

    $mciLine = $import->lines->firstWhere('account_code', '401MCI000000');

    expect($mciLine->supplier_id)->toBe($supplier->id);
});

it('place un compte non reconnu dans la file "à affecter" et crée le mapping en attente', function () {
    $entity = Entity::factory()->create();
    $user = User::factory()->create();

    $import = app(BalanceImportService::class)->import(
        entity: $entity,
        period: '2025-12',
        user: $user,
        filename: 'balance_ecogwada.csv',
        rows: makeEcogwadaRows(),
    );

    $mciLine = $import->lines->firstWhere('account_code', '401MCI000000');

    expect($mciLine->supplier_id)->toBeNull();

    $mapping = AccountMapping::where('entity_id', $entity->id)
        ->where('account_code', '401MCI000000')
        ->first();

    expect($mapping)->not->toBeNull()
        ->and($mapping->supplier_id)->toBeNull();
});

it('ne duplique pas le mapping lors d\'un second import du même compte', function () {
    $entity = Entity::factory()->create();
    $user = User::factory()->create();
    $service = app(BalanceImportService::class);

    $service->import($entity, '2025-12', $user, 'balance1.csv', makeEcogwadaRows());
    $service->import($entity, '2026-01', $user, 'balance2.csv', makeEcogwadaRows());

    expect(AccountMapping::where('entity_id', $entity->id)->where('account_code', '401MCI000000')->count())
        ->toBe(1);
});
