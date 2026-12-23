<?php

use App\Models\AccountMapping;
use App\Models\BalanceLine;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\User;

function tempMultiSupplierCsv(string $header, array $lines): string
{
    $path = tempnam(sys_get_temp_dir(), 'balance_multi_').'.csv';
    file_put_contents($path, $header."\n".implode("\n", $lines)."\n");

    return $path;
}

function uploadMultiSupplierCsv(string $path): \Illuminate\Http\UploadedFile
{
    return new \Illuminate\Http\UploadedFile($path, 'balance.csv', 'text/csv', null, true);
}

it('résout automatiquement une ligne dont le SIRET correspond à un fournisseur connu', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI', 'siret' => '73282932000074']);

    $path = tempMultiSupplierCsv(
        'Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1;SIRET',
        ['401MCI000000;MCI;0,00;152536,95;0,00;0,00;73282932000074']
    );

    $response = $this->actingAs($user)->post(route('balances.import.multi.preview'), [
        'entity_id' => $entity->id,
        'period_start' => '01/11/2026',
        'period_end' => '30/11/2026',
        'file' => uploadMultiSupplierCsv($path),
    ]);

    $response->assertOk();
    $rows = $response->viewData('rows');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['resolved_supplier_id'])->toBe($supplier->id)
        ->and($rows[0]['resolved_supplier_name'])->toBe('MCI');
});

it('laisse une ligne non résolue quand le SIRET ne correspond à aucun fournisseur', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();

    $path = tempMultiSupplierCsv(
        'Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1;SIRET',
        ['401INCONNU00;Inconnu;0,00;1000,00;0,00;0,00;99999999999999']
    );

    $response = $this->actingAs($user)->post(route('balances.import.multi.preview'), [
        'entity_id' => $entity->id,
        'period_start' => '01/11/2026',
        'period_end' => '30/11/2026',
        'file' => uploadMultiSupplierCsv($path),
    ]);

    expect($response->viewData('rows')[0]['resolved_supplier_id'])->toBeNull();
});

it('retombe sur un AccountMapping existant quand la ligne n\'a pas de SIRET', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'CHRONOPOST']);
    AccountMapping::create(['entity_id' => $entity->id, 'account_code' => '401CHRONOPO0', 'supplier_id' => $supplier->id]);

    $path = tempMultiSupplierCsv(
        'Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1',
        ['401CHRONOPO0;CHRONOPOST;0,00;832,50;0,00;0,00']
    );

    $response = $this->actingAs($user)->post(route('balances.import.multi.preview'), [
        'entity_id' => $entity->id,
        'period_start' => '01/11/2026',
        'period_end' => '30/11/2026',
        'file' => uploadMultiSupplierCsv($path),
    ]);

    expect($response->viewData('rows')[0]['resolved_supplier_id'])->toBe($supplier->id);
});

it('bloque la confirmation si une ligne non retirée n\'a aucun fournisseur rattaché', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();

    $path = tempMultiSupplierCsv(
        'Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1',
        ['401INCONNU00;Inconnu;0,00;1000,00;0,00;0,00']
    );

    $preview = $this->actingAs($user)->post(route('balances.import.multi.preview'), [
        'entity_id' => $entity->id,
        'period_start' => '01/11/2026',
        'period_end' => '30/11/2026',
        'file' => uploadMultiSupplierCsv($path),
    ]);

    $token = $preview->viewData('token');

    $response = $this->actingAs($user)->post(route('balances.import.multi.confirm'), [
        'token' => $token,
        'resolutions' => [0 => ['supplier_id' => '']],
    ]);

    $response->assertSessionHasErrors('resolutions');
    expect(BalanceLine::count())->toBe(0);
});

it('confirme l\'import, écarte les lignes retirées et met à jour l\'AccountMapping', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplierA = Supplier::factory()->create(['unified_name' => 'A']);
    $supplierB = Supplier::factory()->create(['unified_name' => 'B']);
    // Mapping préexistant non résolu, que la confirmation doit corriger.
    AccountMapping::create(['entity_id' => $entity->id, 'account_code' => '401A000000000', 'supplier_id' => null]);

    $path = tempMultiSupplierCsv(
        'Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1',
        [
            '401A000000000;A;0,00;1000,00;0,00;0,00',
            '401B000000000;B;0,00;2000,00;0,00;0,00',
        ]
    );

    $preview = $this->actingAs($user)->post(route('balances.import.multi.preview'), [
        'entity_id' => $entity->id,
        'period_start' => '01/11/2026',
        'period_end' => '30/11/2026',
        'file' => uploadMultiSupplierCsv($path),
    ]);

    $token = $preview->viewData('token');

    $response = $this->actingAs($user)->post(route('balances.import.multi.confirm'), [
        'token' => $token,
        'resolutions' => [
            0 => ['supplier_id' => $supplierA->id],
            1 => ['excluded' => '1'],
        ],
    ]);

    $response->assertRedirect(route('balances.create'));
    expect(BalanceLine::count())->toBe(1);

    $line = BalanceLine::where('account_code', '401A000000000')->firstOrFail();
    expect($line->supplier_id)->toBe($supplierA->id);

    $mapping = AccountMapping::where(['entity_id' => $entity->id, 'account_code' => '401A000000000'])->firstOrFail();
    expect($mapping->supplier_id)->toBe($supplierA->id);

    expect(BalanceLine::where('account_code', '401B000000000')->exists())->toBeFalse();
});

it('redirige vers la création de balance si le jeton d\'aperçu a expiré', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('balances.import.multi.confirm'), [
        'token' => 'jeton-inexistant',
        'resolutions' => [],
    ])->assertRedirect(route('balances.create'))->assertSessionHasErrors('token');
});
