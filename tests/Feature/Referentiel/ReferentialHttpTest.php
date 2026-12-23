<?php

use App\Models\DefaultCcEmail;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\SupplierContact;
use App\Models\User;

it('affiche le formulaire référentiel pour un utilisateur connecté', function () {
    $user = User::factory()->create();
    Entity::factory()->create(['name' => 'ECOGWADA']);
    Supplier::factory()->create(['unified_name' => 'MCI']);

    $this->actingAs($user)
        ->get(route('referentiel.index'))
        ->assertOk()
        ->assertSee('ECOGWADA')
        ->assertSee('MCI');
});

it('redirige vers le formulaire de connexion pour un visiteur anonyme', function () {
    $this->get(route('referentiel.index'))->assertRedirect(route('login'));
});

it('crée une entité via le formulaire en ne saisissant que le nom', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('referentiel.entities.store'), [
        'name' => 'ECOGWADA',
    ]);

    $response->assertRedirect(route('referentiel.index'));

    expect(Entity::where('name', 'ECOGWADA')->exists())->toBeTrue();
});

it('refuse une entité avec un nom déjà utilisé', function () {
    $user = User::factory()->create();
    Entity::factory()->create(['name' => 'ECOGWADA']);

    $this->actingAs($user)
        ->post(route('referentiel.entities.store'), ['name' => 'ECOGWADA'])
        ->assertSessionHasErrors('name');
});

it('refuse de renommer une entité avec le nom d\'une autre entité', function () {
    $user = User::factory()->create();
    Entity::factory()->create(['name' => 'ECOGWADA']);
    $entity = Entity::factory()->create(['name' => 'MCI']);

    $this->actingAs($user)
        ->put(route('referentiel.entities.update', $entity), ['name' => 'ECOGWADA'])
        ->assertSessionHasErrors('name');
});

it('refuse un fournisseur avec un nom déjà utilisé', function () {
    $user = User::factory()->create();
    Supplier::factory()->create(['unified_name' => 'MCI']);

    $this->actingAs($user)
        ->post(route('referentiel.suppliers.store'), [
            'unified_name' => 'MCI',
            'primary_email' => 'autre@mci.example',
        ])
        ->assertSessionHasErrors('unified_name');
});

it('refuse de renommer un fournisseur avec le nom d\'un autre fournisseur', function () {
    $user = User::factory()->create();
    Supplier::factory()->create(['unified_name' => 'MCI']);
    $supplier = Supplier::factory()->create(['unified_name' => 'CHRONOPOST']);

    $this->actingAs($user)
        ->put(route('referentiel.suppliers.update', $supplier), [
            'unified_name' => 'MCI',
            'primary_email' => 'contact@chronopost.example',
        ])
        ->assertSessionHasErrors('unified_name');
});

it('crée un fournisseur avec seulement un contact principal', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('referentiel.suppliers.store'), [
        'unified_name' => 'CHRONOPOST',
        'primary_email' => 'contact@chronopost.example',
    ])->assertRedirect(route('referentiel.index'));

    $supplier = Supplier::where('unified_name', 'CHRONOPOST')->firstOrFail();

    expect($supplier->contacts)->toHaveCount(1)
        ->and($supplier->contacts->first()->role)->toBe('primary');
});

it('refuse un fournisseur sans contact principal', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('referentiel.suppliers.store'), ['unified_name' => 'SANS CONTACT'])
        ->assertSessionHasErrors('primary_email');
});

it('crée un fournisseur avec son SIRET et répond en JSON pour une requête ajax', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('referentiel.suppliers.store'), [
        'unified_name' => 'ACME CORP',
        'primary_email' => 'contact@acme.example',
        'siret' => '73282932000074',
    ]);

    $response->assertCreated();
    $supplier = Supplier::where('unified_name', 'ACME CORP')->firstOrFail();
    $response->assertJson(['id' => $supplier->id, 'unified_name' => 'ACME CORP']);
    expect($supplier->siret)->toBe('73282932000074');
});

it('refuse en JSON un SIRET déjà utilisé par un autre fournisseur', function () {
    $user = User::factory()->create();
    Supplier::factory()->create(['siret' => '73282932000074']);

    $this->actingAs($user)->postJson(route('referentiel.suppliers.store'), [
        'unified_name' => 'AUTRE FOURNISSEUR',
        'primary_email' => 'contact@autre.example',
        'siret' => '73282932000074',
    ])->assertStatus(422)->assertJsonValidationErrors('siret');
});

it('modifie le nom d\'une entité existante', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);

    $this->actingAs($user)->put(route('referentiel.entities.update', $entity), [
        'name' => 'ECOGWADA RENOMMÉ',
    ])->assertRedirect(route('referentiel.index'));

    $this->assertDatabaseHas('entities', ['id' => $entity->id, 'name' => 'ECOGWADA RENOMMÉ']);
});

it('supprime une entité', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();

    $this->actingAs($user)->delete(route('referentiel.entities.destroy', $entity))
        ->assertRedirect(route('referentiel.index'));

    $this->assertDatabaseMissing('entities', ['id' => $entity->id]);
});

it('modifie un fournisseur existant, y compris ses contacts', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    $supplier->contacts()->create(['email' => 'ancien@mci.example', 'role' => 'primary']);

    $this->actingAs($user)->put(route('referentiel.suppliers.update', $supplier), [
        'unified_name' => 'MCI TELECOM',
        'siret' => '73282932000074',
        'primary_email' => 'nouveau@mci.example',
    ])->assertRedirect(route('referentiel.index'));

    $supplier->refresh();
    $primaryContact = $supplier->contacts->firstWhere('role', 'primary');

    expect($supplier->unified_name)->toBe('MCI TELECOM')
        ->and($supplier->siret)->toBe('73282932000074')
        ->and($primaryContact->email)->toBe('nouveau@mci.example');
});

it('synchronise les e-mails secondaires d\'un fournisseur (ajout, filtrage des doublons et de l\'email principal)', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    $supplier->contacts()->create(['email' => 'contact@mci.example', 'role' => 'primary']);

    $this->actingAs($user)->put(route('referentiel.suppliers.update', $supplier), [
        'unified_name' => 'MCI',
        'primary_email' => 'contact@mci.example',
        'secondary_emails' => [
            'secondaire1@mci.example',
            'secondaire1@mci.example',
            '',
            'contact@mci.example',
        ],
    ])->assertRedirect(route('referentiel.index'));

    $supplier->refresh();
    $secondaryEmails = $supplier->contacts->where('role', 'secondary')->pluck('email');

    expect($secondaryEmails)->toHaveCount(1)
        ->and($secondaryEmails->first())->toBe('secondaire1@mci.example');
});

it('remplace entièrement les e-mails secondaires d\'un fournisseur lors d\'une nouvelle modification', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    $supplier->contacts()->create(['email' => 'contact@mci.example', 'role' => 'primary']);
    $supplier->contacts()->create(['email' => 'ancien-secondaire@mci.example', 'role' => 'secondary']);

    $this->actingAs($user)->put(route('referentiel.suppliers.update', $supplier), [
        'unified_name' => 'MCI',
        'primary_email' => 'contact@mci.example',
        'secondary_emails' => ['nouveau-secondaire@mci.example'],
    ])->assertRedirect(route('referentiel.index'));

    $supplier->refresh();
    $secondaryEmails = $supplier->contacts->where('role', 'secondary')->pluck('email');

    expect($secondaryEmails->toArray())->toBe(['nouveau-secondaire@mci.example']);
});

it('supprime un fournisseur', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $supplier->contacts()->create(['email' => 'contact@fournisseur.example', 'role' => 'primary']);

    $this->actingAs($user)->delete(route('referentiel.suppliers.destroy', $supplier))
        ->assertRedirect(route('referentiel.index'));

    $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    $this->assertDatabaseMissing('supplier_contacts', ['supplier_id' => $supplier->id]);
});

it('ajoute un e-mail à la liste des Cc par défaut', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('referentiel.default-cc-emails.store'), [
        'email' => 'collegue@interne.test',
    ])->assertRedirect(route('referentiel.index'));

    $this->assertDatabaseHas('default_cc_emails', ['email' => 'collegue@interne.test']);
});

it('refuse un e-mail déjà présent dans la liste des Cc par défaut', function () {
    $user = User::factory()->create();
    DefaultCcEmail::create(['email' => 'collegue@interne.test']);

    $this->actingAs($user)->post(route('referentiel.default-cc-emails.store'), [
        'email' => 'collegue@interne.test',
    ])->assertInvalid('email');
});

it('retire un e-mail de la liste des Cc par défaut', function () {
    $user = User::factory()->create();
    $defaultCcEmail = DefaultCcEmail::create(['email' => 'collegue@interne.test']);

    $this->actingAs($user)->delete(route('referentiel.default-cc-emails.destroy', $defaultCcEmail))
        ->assertRedirect(route('referentiel.index'));

    $this->assertDatabaseMissing('default_cc_emails', ['id' => $defaultCcEmail->id]);
});
