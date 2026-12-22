<?php

use App\Models\AccountMapping;
use App\Models\BalanceLine;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\User;

it('crée une ligne de balance manuellement en choisissant juste le fournisseur et le montant', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI Telecom']);
    AccountMapping::create(['entity_id' => $entity->id, 'account_code' => '401MCI000000', 'account_label' => 'MCI', 'supplier_id' => $supplier->id]);

    $response = $this->actingAs($user)->post(route('balances.manual.store'), [
        'supplier_id' => $supplier->id,
        'period_start' => '01/12/2025',
        'period_end' => '31/12/2025',
        'signed_balance' => '1 200,50',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('status');

    $line = BalanceLine::where('account_code', '401MCI000000')->firstOrFail();

    $response->assertSessionHas('created_line_id', $line->id);

    expect($line->signed_balance)->toBe(120050)
        ->and($line->label)->toBe('MCI')
        ->and($line->import->entity_id)->toBe($entity->id)
        ->and($line->import->filename)->toBe('Saisie manuelle');
});

it('crée une ligne manuelle avec un montant négatif (créance)', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    AccountMapping::create(['entity_id' => $entity->id, 'account_code' => '401CRE000000', 'account_label' => 'Créance', 'supplier_id' => $supplier->id]);

    $this->actingAs($user)->post(route('balances.manual.store'), [
        'supplier_id' => $supplier->id,
        'period_start' => '01/12/2025',
        'period_end' => '31/12/2025',
        'signed_balance' => '-350,00',
    ])->assertRedirect();

    expect(BalanceLine::where('account_code', '401CRE000000')->firstOrFail()->signed_balance)
        ->toBe(-35000);
});

it('crée une ligne manuelle pour un fournisseur rattaché via un code auxiliaire non-401', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => '3 G Win']);
    AccountMapping::create(['entity_id' => $entity->id, 'account_code' => 'F3GWIN', 'account_label' => '3 G Win', 'supplier_id' => $supplier->id]);

    $this->actingAs($user)->post(route('balances.manual.store'), [
        'supplier_id' => $supplier->id,
        'period_start' => '01/12/2025',
        'period_end' => '31/12/2025',
        'signed_balance' => '100,00',
    ])->assertRedirect();

    expect(BalanceLine::where('account_code', 'F3GWIN')->exists())->toBeTrue();
});

it('crée une ligne manuelle avec un montant rond sans centimes', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    AccountMapping::create(['entity_id' => $entity->id, 'account_code' => '401RND000000', 'account_label' => 'Rond', 'supplier_id' => $supplier->id]);

    $this->actingAs($user)->post(route('balances.manual.store'), [
        'supplier_id' => $supplier->id,
        'period_start' => '01/12/2025',
        'period_end' => '31/12/2025',
        'signed_balance' => '500000',
    ])->assertRedirect();

    expect(BalanceLine::where('account_code', '401RND000000')->firstOrFail()->signed_balance)
        ->toBe(50000000);
});

it('refuse un fournisseur qui n\'est rattaché à aucune société', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();

    $this->actingAs($user)->post(route('balances.manual.store'), [
        'supplier_id' => $supplier->id,
        'period_start' => '01/12/2025',
        'period_end' => '31/12/2025',
        'signed_balance' => '100,00',
    ])->assertSessionHasErrors('supplier_id');
});

it('exige de choisir la société quand le fournisseur est rattaché à plusieurs sociétés', function () {
    $user = User::factory()->create();
    $entityA = Entity::factory()->create();
    $entityB = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    AccountMapping::create(['entity_id' => $entityA->id, 'account_code' => '401AAA000000', 'supplier_id' => $supplier->id]);
    AccountMapping::create(['entity_id' => $entityB->id, 'account_code' => '401BBB000000', 'supplier_id' => $supplier->id]);

    $this->actingAs($user)->post(route('balances.manual.store'), [
        'supplier_id' => $supplier->id,
        'period_start' => '01/12/2025',
        'period_end' => '31/12/2025',
        'signed_balance' => '100,00',
    ])->assertSessionHasErrors('entity_id');

    $this->actingAs($user)->post(route('balances.manual.store'), [
        'supplier_id' => $supplier->id,
        'entity_id' => $entityB->id,
        'period_start' => '01/12/2025',
        'period_end' => '31/12/2025',
        'signed_balance' => '100,00',
    ])->assertRedirect();

    expect(BalanceLine::where('account_code', '401BBB000000')->exists())->toBeTrue();
});

it('refuse un montant mal formaté', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    AccountMapping::create(['entity_id' => $entity->id, 'account_code' => '401MCI000000', 'supplier_id' => $supplier->id]);

    $this->actingAs($user)->post(route('balances.manual.store'), [
        'supplier_id' => $supplier->id,
        'period_start' => '01/12/2025',
        'period_end' => '31/12/2025',
        'signed_balance' => '1200.5',
    ])->assertSessionHasErrors('signed_balance');
});

it('redirige vers le formulaire de connexion pour un visiteur anonyme', function () {
    $this->post(route('balances.manual.store'), [])->assertRedirect(route('login'));
});
