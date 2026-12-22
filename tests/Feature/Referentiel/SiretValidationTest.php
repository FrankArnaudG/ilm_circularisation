<?php

use App\Models\Supplier;
use App\Models\User;
use App\Support\Siret;
use Illuminate\Support\Facades\Http;

it('valide le format et la clé de contrôle Luhn d\'un SIRET correct', function () {
    expect(Siret::isValidFormat('73282932000074'))->toBeTrue()
        ->and(Siret::isValidChecksum('73282932000074'))->toBeTrue();
});

it('refuse un SIRET de mauvais format', function () {
    expect(Siret::isValidFormat('12345'))->toBeFalse()
        ->and(Siret::isValidFormat('ABCDEFGHIJ1234'))->toBeFalse();
});

it('refuse un SIRET au bon format mais à la clé de contrôle invalide', function () {
    expect(Siret::isValidFormat('73282932000075'))->toBeTrue()
        ->and(Siret::isValidChecksum('73282932000075'))->toBeFalse();
});

it('accepte les SIRET de La Poste sans vérifier la clé (exception documentée)', function () {
    expect(Siret::isValidChecksum('35600000000048'))->toBeTrue();
});

it('refuse d\'enregistrer un SIRET à la clé de contrôle invalide', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $supplier->contacts()->create(['email' => 'contact@fournisseur.example', 'role' => 'primary']);

    $this->actingAs($user)->put(route('referentiel.suppliers.update', $supplier), [
        'unified_name' => $supplier->unified_name,
        'siret' => '73282932000075',
        'primary_email' => 'contact@fournisseur.example',
    ])->assertSessionHasErrors('siret');
});

it('refuse deux fournisseurs avec le même SIRET', function () {
    $user = User::factory()->create();
    Supplier::factory()->create(['siret' => '73282932000074']);
    $supplier = Supplier::factory()->create();
    $supplier->contacts()->create(['email' => 'contact@fournisseur.example', 'role' => 'primary']);

    $this->actingAs($user)->put(route('referentiel.suppliers.update', $supplier), [
        'unified_name' => $supplier->unified_name,
        'siret' => '73282932000074',
        'primary_email' => 'contact@fournisseur.example',
    ])->assertSessionHasErrors('siret');
});

it('accepte d\'enregistrer un SIRET valide et unique', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $supplier->contacts()->create(['email' => 'contact@fournisseur.example', 'role' => 'primary']);

    $this->actingAs($user)->put(route('referentiel.suppliers.update', $supplier), [
        'unified_name' => $supplier->unified_name,
        'siret' => '73282932000074',
        'primary_email' => 'contact@fournisseur.example',
    ])->assertSessionDoesntHaveErrors('siret');

    expect($supplier->fresh()->siret)->toBe('73282932000074');
});

it('vérifie en temps réel un SIRET valide et le trouve dans la base publique des entreprises', function () {
    Http::fake([
        'recherche-entreprises.api.gouv.fr/*' => Http::response([
            'results' => [[
                'nom_complet' => 'MCI TELECOM',
                'siege' => ['siret' => '73282932000074'],
                'matching_etablissements' => [],
            ]],
        ], 200),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('referentiel.suppliers.siret-check', ['siret' => '73282932000074']))
        ->assertOk()
        ->assertJson([
            'valid_format' => true,
            'valid_checksum' => true,
            'already_used' => false,
            'insee_checked' => true,
            'insee_exists' => true,
            'insee_company_name' => 'MCI TELECOM',
        ]);
});

it('vérifie en temps réel un SIRET introuvable dans la base publique des entreprises', function () {
    Http::fake([
        'recherche-entreprises.api.gouv.fr/*' => Http::response(['results' => []], 200),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('referentiel.suppliers.siret-check', ['siret' => '73282932000074']))
        ->assertOk()
        ->assertJson([
            'insee_checked' => true,
            'insee_exists' => false,
        ]);
});

it('ne bloque jamais la saisie quand le service public est indisponible', function () {
    Http::fake([
        'recherche-entreprises.api.gouv.fr/*' => Http::response([], 503),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('referentiel.suppliers.siret-check', ['siret' => '73282932000074']))
        ->assertOk()
        ->assertJson([
            'valid_format' => true,
            'valid_checksum' => true,
            'insee_checked' => false,
            'insee_exists' => null,
        ]);
});

it('signale un SIRET déjà utilisé sans appeler le service public', function () {
    Http::fake();
    Supplier::factory()->create(['siret' => '73282932000074']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('referentiel.suppliers.siret-check', ['siret' => '73282932000074']))
        ->assertOk()
        ->assertJson(['already_used' => true, 'insee_checked' => false]);

    Http::assertNothingSent();
});

it('refuse l\'accès à un invité pour la vérification de SIRET', function () {
    $this->getJson(route('referentiel.suppliers.siret-check', ['siret' => '73282932000074']))
        ->assertUnauthorized();
});

it('vérifie en temps réel la disponibilité du nom unifié', function () {
    $user = User::factory()->create();
    Supplier::factory()->create(['unified_name' => 'MCI']);

    $this->actingAs($user)
        ->getJson(route('referentiel.suppliers.name-check', ['unified_name' => 'MCI']))
        ->assertOk()
        ->assertJson(['available' => false]);

    $this->actingAs($user)
        ->getJson(route('referentiel.suppliers.name-check', ['unified_name' => 'CHRONOPOST']))
        ->assertOk()
        ->assertJson(['available' => true]);
});

it('ignore le fournisseur lui-même lors de la vérification du nom unifié', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);

    $this->actingAs($user)
        ->getJson(route('referentiel.suppliers.name-check', ['unified_name' => 'MCI', 'supplier_id' => $supplier->id]))
        ->assertOk()
        ->assertJson(['available' => true]);
});
