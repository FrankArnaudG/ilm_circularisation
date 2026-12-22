<?php

use App\Models\BalanceImport;
use App\Models\BalanceLine;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\SupplierContact;
use App\Models\User;
use App\Services\Campaign\CampaignCreationService;

function createPreviewLine(Entity $entity, string $period, User $user, string $accountCode, ?int $supplierId, int $signedBalance): BalanceLine
{
    $import = BalanceImport::factory()->create([
        'entity_id' => $entity->id,
        'period' => $period,
        'imported_by' => $user->id,
    ]);

    return BalanceLine::factory()->create([
        'import_id' => $import->id,
        'account_code' => $accountCode,
        'supplier_id' => $supplierId,
        'signed_balance' => $signedBalance,
    ]);
}

it('prévisualise sans rien persister en base', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    $user = User::factory()->create();
    SupplierContact::factory()->create(['supplier_id' => $supplier->id]);

    createPreviewLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $preview = app(CampaignCreationService::class)->preview('2025-12');

    expect($preview)->toHaveCount(1)
        ->and(\App\Models\Campaign::count())->toBe(0)
        ->and(\App\Models\CirculationRequest::count())->toBe(0);
});

it('inclut le total et les entités par fournisseur', function () {
    $entityA = Entity::factory()->create(['name' => 'ECOGWADA']);
    $entityB = Entity::factory()->create(['name' => 'AUTRE']);
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    $user = User::factory()->create();

    createPreviewLine($entityA, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);
    createPreviewLine($entityB, '2025-12', $user, '401MCI000001', $supplier->id, 10000);

    $preview = app(CampaignCreationService::class)->preview('2025-12');

    $row = $preview->firstWhere('supplier.id', $supplier->id);

    expect($row['entities'])->toHaveCount(2)
        ->and($row['total_cents'])->toBe(15263695);
});

it('signale un fournisseur sans contact e-mail', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'SANS CONTACT']);
    $user = User::factory()->create();

    createPreviewLine($entity, '2025-12', $user, '401SC', $supplier->id, 10000);

    $preview = app(CampaignCreationService::class)->preview('2025-12');

    expect($preview->first()['has_contact'])->toBeFalse();
});

it('expose l\'adresse réelle du contact principal', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();
    SupplierContact::factory()->create(['supplier_id' => $supplier->id, 'email' => 'principal@test.com', 'role' => 'primary']);

    createPreviewLine($entity, '2025-12', $user, '401AVEC', $supplier->id, 10000);

    $preview = app(CampaignCreationService::class)->preview('2025-12');

    expect($preview->first()['primary_email'])->toBe('principal@test.com');
});

it('ne signale pas d\'alerte si un contact existe', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();
    SupplierContact::factory()->create(['supplier_id' => $supplier->id]);

    createPreviewLine($entity, '2025-12', $user, '401AVEC', $supplier->id, 10000);

    $preview = app(CampaignCreationService::class)->preview('2025-12');

    expect($preview->first()['has_contact'])->toBeTrue();
});
