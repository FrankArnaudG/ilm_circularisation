<?php

use App\Models\AccountMapping;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\User;

function updateSupplierPayload(Supplier $supplier, array $overrides = []): array
{
    return array_merge([
        'unified_name' => $supplier->unified_name,
        'primary_email' => 'contact@fournisseur.example',
    ], $overrides);
}

it('rattache une entité à un fournisseur via entity_ids, sans générer de compte auxiliaire', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI Telecom']);

    $this->actingAs($user)->put(
        route('referentiel.suppliers.update', $supplier),
        updateSupplierPayload($supplier, ['entity_ids' => [$entity->id]])
    )->assertRedirect(route('referentiel.index'));

    $this->assertDatabaseHas('account_mappings', [
        'entity_id' => $entity->id,
        'account_code' => null,
        'supplier_id' => $supplier->id,
    ]);
});

it('rattache deux fournisseurs distincts à la même entité sans collision de compte auxiliaire', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $otherSupplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    $supplier = Supplier::factory()->create(['unified_name' => 'mci']);

    AccountMapping::create([
        'entity_id' => $entity->id,
        'account_code' => null,
        'supplier_id' => $otherSupplier->id,
    ]);

    $this->actingAs($user)->put(
        route('referentiel.suppliers.update', $supplier),
        updateSupplierPayload($supplier, ['entity_ids' => [$entity->id]])
    )->assertRedirect(route('referentiel.index'));

    expect(AccountMapping::where('entity_id', $entity->id)->count())->toBe(2)
        ->and(AccountMapping::where('entity_id', $entity->id)->where('supplier_id', $supplier->id)->exists())->toBeTrue()
        ->and(AccountMapping::where('entity_id', $entity->id)->where('supplier_id', $otherSupplier->id)->exists())->toBeTrue();
});

it('ne recrée pas de compte auxiliaire si déjà rattaché à cette entité', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();

    $mapping = AccountMapping::factory()->create([
        'entity_id' => $entity->id,
        'account_code' => 'EXISTANT',
        'supplier_id' => $supplier->id,
    ]);

    $this->actingAs($user)->put(
        route('referentiel.suppliers.update', $supplier),
        updateSupplierPayload($supplier, ['entity_ids' => [$entity->id]])
    )->assertRedirect(route('referentiel.index'));

    expect(AccountMapping::where('entity_id', $entity->id)->where('supplier_id', $supplier->id)->count())->toBe(1)
        ->and($mapping->fresh()->account_code)->toBe('EXISTANT');
});

it('détache une entité retirée de la liste, sans supprimer le compte auxiliaire', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $mapping = AccountMapping::factory()->create([
        'entity_id' => $entity->id,
        'account_code' => 'FMCITEL',
        'supplier_id' => $supplier->id,
    ]);

    $this->actingAs($user)->put(
        route('referentiel.suppliers.update', $supplier),
        updateSupplierPayload($supplier, ['entity_ids' => []])
    )->assertRedirect(route('referentiel.index'));

    $mapping->refresh();
    expect($mapping->supplier_id)->toBeNull()
        ->and(AccountMapping::where('id', $mapping->id)->exists())->toBeTrue();
});
