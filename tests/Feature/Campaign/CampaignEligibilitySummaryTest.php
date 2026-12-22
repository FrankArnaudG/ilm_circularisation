<?php

use App\Models\BalanceImport;
use App\Models\BalanceLine;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Campaign\CampaignCreationService;
use Illuminate\Support\Carbon;

function createEligibilityLine(Entity $entity, string $period, User $user, string $accountCode, ?int $supplierId, int $signedBalance): BalanceLine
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

it('marque une période comme éligible quand elle a au moins un fournisseur à solde significatif', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();

    createEligibilityLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15000);

    $summary = app(CampaignCreationService::class)->eligibilitySummary();

    $row = $summary->firstWhere('period', '2025-12');

    expect($row['supplier_count'])->toBe(1)
        ->and($row['campaign'])->toBeNull();
});

it('marque une période comme non éligible quand aucun compte n\'est affecté', function () {
    $entity = Entity::factory()->create();
    $user = User::factory()->create();

    createEligibilityLine($entity, '2025-11', $user, '401INCONNU', null, 50000);

    $summary = app(CampaignCreationService::class)->eligibilitySummary();

    $row = $summary->firstWhere('period', '2025-11');

    expect($row['supplier_count'])->toBe(0);
});

it('signale qu\'une période a déjà une campagne', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $user = User::factory()->create();

    createEligibilityLine($entity, '2025-10', $user, '401MCI000000', $supplier->id, 15000);

    app(CampaignCreationService::class)->create('2025-10', Carbon::parse('2025-10-31'), Carbon::parse('2025-11-15'), 5);

    $summary = app(CampaignCreationService::class)->eligibilitySummary();

    $row = $summary->firstWhere('period', '2025-10');

    expect($row['campaign'])->not->toBeNull()
        ->and($row['campaign']->period)->toBe('2025-10');
});
