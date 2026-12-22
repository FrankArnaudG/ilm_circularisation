<?php

use App\Models\AccountMapping;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\SupplierEntityAlias;
use App\Models\User;
use Illuminate\Database\QueryException;

it('refuse deux entités avec le même nom', function () {
    Entity::factory()->create(['name' => 'ECOGWADA']);

    expect(fn () => Entity::factory()->create(['name' => 'ECOGWADA']))
        ->toThrow(QueryException::class);
});

it('enregistre l\'alias du cas MCI : nom "I LOVE MOBILE" et compte "ECOGWADA"', function () {
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);

    $alias = SupplierEntityAlias::factory()->create([
        'entity_id' => $entity->id,
        'supplier_id' => $supplier->id,
        'name_at_supplier' => 'I LOVE MOBILE',
        'customer_account_at_supplier' => 'ECOGWADA',
    ]);

    expect($alias->entity->is($entity))->toBeTrue()
        ->and($alias->supplier->is($supplier))->toBeTrue()
        ->and($alias->name_at_supplier)->toBe('I LOVE MOBILE')
        ->and($alias->customer_account_at_supplier)->toBe('ECOGWADA');
});

it('refuse un second alias pour le même couple fournisseur/entité', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();

    SupplierEntityAlias::factory()->create([
        'entity_id' => $entity->id,
        'supplier_id' => $supplier->id,
    ]);

    expect(fn () => SupplierEntityAlias::factory()->create([
        'entity_id' => $entity->id,
        'supplier_id' => $supplier->id,
    ]))->toThrow(QueryException::class);
});

it('permet de rattacher plusieurs comptes ERP au même fournisseur unifié (cas doublons Chronopost)', function () {
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'CHRONOPOST']);

    AccountMapping::factory()->create([
        'entity_id' => $entity->id,
        'supplier_id' => $supplier->id,
        'account_code' => '401100011000',
    ]);
    AccountMapping::factory()->create([
        'entity_id' => $entity->id,
        'supplier_id' => $supplier->id,
        'account_code' => '401CHRONOPO',
    ]);

    expect($supplier->accountMappings)->toHaveCount(2);
});

it('place un compte non reconnu dans la file "à affecter" (supplier_id nul)', function () {
    $mapping = AccountMapping::factory()->create(['supplier_id' => null]);

    expect($mapping->supplier)->toBeNull();
});

it('refuse deux mappings avec le même couple entité/code de compte', function () {
    $entity = Entity::factory()->create();

    AccountMapping::factory()->create(['entity_id' => $entity->id, 'account_code' => '401MCI000000']);

    expect(fn () => AccountMapping::factory()->create([
        'entity_id' => $entity->id,
        'account_code' => '401MCI000000',
    ]))->toThrow(QueryException::class);
});

it('attribue le rôle préparateur par défaut à un utilisateur', function () {
    $user = User::factory()->create();

    expect($user->role)->toBe('preparer');
});
