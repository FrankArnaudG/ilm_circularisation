<?php

use App\Models\AuditLog;
use App\Models\BalanceImport;
use App\Models\BalanceLine;
use App\Models\Campaign;
use App\Models\CirculationRequest;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\SupplierContact;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

function seedCampaignBalanceLine(Entity $entity, string $period, User $user, string $accountCode, ?int $supplierId, int $signedBalance): BalanceLine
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

it('affiche le formulaire de création de campagne pour un utilisateur connecté', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('campaigns.create'))
        ->assertOk()
        ->assertSee('Créer une campagne de circularisation');
});

it('pré-sélectionne uniquement la ligne visée via le paramètre line_id (lien « Lancer la campagne »)', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $line = seedCampaignBalanceLine($entity, '2026-07', $user, '401ABC000000', $supplier->id, 15000);

    $response = $this->actingAs($user)->get(route('campaigns.create', ['line_id' => $line->id]));

    $response->assertOk()
        ->assertSee("JSON.parse('[".$line->id."]')", escape: false);
});

it('pré-remplit la date d\'arrêté avec la fin de la période importée', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();

    $import = BalanceImport::factory()->create([
        'entity_id' => $entity->id,
        'period' => '2026-07',
        'period_start' => '2026-07-01',
        'period_end' => '2026-07-31',
        'imported_by' => $user->id,
    ]);
    $line = BalanceLine::factory()->create([
        'import_id' => $import->id,
        'account_code' => '401ABC000000',
        'supplier_id' => $supplier->id,
        'signed_balance' => 15000,
    ]);

    $response = $this->actingAs($user)->get(route('campaigns.create', ['line_id' => $line->id]));

    $response->assertOk()->assertSee('2026-07-31', escape: false);
});

it('pré-sélectionne uniquement la ligne visée sans embarquer les autres lignes du même fournisseur', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplierA = Supplier::factory()->create();
    $supplierB = Supplier::factory()->create();
    seedCampaignBalanceLine($entity, '2026-07', $user, '401ABC000000', $supplierA->id, 15000);
    $lineB = seedCampaignBalanceLine($entity, '2026-07', $user, '401DEF000000', $supplierB->id, 20000);

    $response = $this->actingAs($user)->get(route('campaigns.create', ['line_id' => $lineB->id]));

    $response->assertOk()
        ->assertSee("JSON.parse('[".$lineB->id."]')", escape: false);
});

it('redirige un invité vers la connexion', function () {
    $this->get(route('campaigns.create'))->assertRedirect(route('login'));
});

it('prévisualise les destinataires sans rien persister', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);

    $line = seedCampaignBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $response = $this->actingAs($user)->post(route('campaigns.preview'), [
        'line_ids' => [$line->id],
        'cutoff_date' => '2025-12-31',
        'due_date' => '2026-01-31',
    ]);

    $response->assertOk()
        ->assertSee('MCI')
        ->assertSee('152 536,95 €')
        // Pas de contact principal : le champ « À » reste éditable (plus de
        // badge bloquant), avec une invite à saisir une adresse à la main.
        ->assertSee('Aucun contact — saisis une adresse');

    expect(Campaign::count())->toBe(0);
});

it('prévisualise sans exiger de date limite de réponse (saisie désormais sur cet écran)', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);

    $line = seedCampaignBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $this->actingAs($user)->post(route('campaigns.preview'), [
        'line_ids' => [$line->id],
        'cutoff_date' => '2025-12-31',
    ])
        ->assertOk()
        ->assertSee('MCI');
});

it('affiche un champ éditable pour la date limite de réponse sur la prévisualisation', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);

    $line = seedCampaignBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $this->actingAs($user)->post(route('campaigns.preview'), [
        'line_ids' => [$line->id],
        'cutoff_date' => '2025-12-31',
    ])
        ->assertOk()
        ->assertSee('id="due_date" name="due_date"', escape: false)
        // Plus de modale ni de date d'arrêté/tolérance à confirmer avant
        // d'arriver ici : ces deux éléments ont disparu avec la modale.
        ->assertDontSee('Lancer la campagne');
});

it('refuse de créer la campagne sans date limite de réponse', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    SupplierContact::factory()->create(['supplier_id' => $supplier->id]);

    $line = seedCampaignBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $this->actingAs($user)->post(route('campaigns.store'), [
        'line_ids' => [$line->id],
        'cutoff_date' => '2025-12-31',
    ])->assertSessionHasErrors('due_date');

    expect(Campaign::count())->toBe(0);
});

it('crée la campagne et n\'affiche jamais le lien à usage unique sur la fiche campagne', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    SupplierContact::factory()->create(['supplier_id' => $supplier->id]);

    $line = seedCampaignBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $storeResponse = $this->actingAs($user)->post(route('campaigns.store'), [
        'line_ids' => [$line->id],
        'cutoff_date' => '2025-12-31',
        'due_date' => '2026-01-31',
    ]);

    $campaign = Campaign::first();
    expect($campaign)->not->toBeNull()
        ->and($campaign->tolerance_cents)->toBe(0)
        ->and(CirculationRequest::count())->toBe(1);

    $storeResponse->assertRedirect(route('campaigns.show', $campaign));

    expect(AuditLog::where('action', 'campaign.created')->where('object_id', $campaign->id)->exists())->toBeTrue();

    // Le lien n'est jamais affiché ici : il n'est transmis au fournisseur que
    // par e-mail, à la création comme à la relance (décision produit).
    $showResponse = $this->actingAs($user)->get(route('campaigns.show', $campaign));
    $showResponse->assertOk()
        ->assertSee('MCI')
        ->assertDontSee('usage unique')
        ->assertDontSee('/portail/');
});

it('applique le "à" ponctuel et envoie les Cc en e-mail séparé, sans lien', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    SupplierContact::factory()->create(['supplier_id' => $supplier->id, 'email' => 'contact@mci.test', 'role' => 'primary']);

    $line = seedCampaignBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $this->actingAs($user)->post(route('campaigns.store'), [
        'line_ids' => [$line->id],
        'cutoff_date' => '2025-12-31',
        'due_date' => '2026-01-31',
        'to_overrides' => [$line->id => 'autre@mci.test'],
        'cc_emails' => 'collegue1@interne.test, collegue2@interne.test',
    ]);

    Mail::assertSent(\App\Mail\CirculationInvitationMail::class, function (\App\Mail\CirculationInvitationMail $mail) {
        return $mail->hasTo('autre@mci.test') && $mail->cc === [];
    });

    Mail::assertSent(\App\Mail\CirculationInvitationCcNoticeMail::class, function (\App\Mail\CirculationInvitationCcNoticeMail $mail) {
        return $mail->hasTo('collegue1@interne.test');
    });

    Mail::assertSent(\App\Mail\CirculationInvitationCcNoticeMail::class, function (\App\Mail\CirculationInvitationCcNoticeMail $mail) {
        return $mail->hasTo('collegue2@interne.test');
    });
});

it('n\'inclut jamais l\'e-mail secondaire d\'un fournisseur dans le champ Cc pré-rempli, seulement le Référentiel', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    SupplierContact::factory()->create([
        'supplier_id' => $supplier->id,
        'role' => 'secondary',
        'email' => 'secondaire@mci.test',
    ]);
    \App\Models\DefaultCcEmail::create(['email' => 'equipe@interne.test']);

    $line = seedCampaignBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $this->actingAs($user)->post(route('campaigns.preview'), [
        'line_ids' => [$line->id],
        'cutoff_date' => '2025-12-31',
        'due_date' => '2026-01-31',
    ])->assertOk()
        // Le champ Cc pré-rempli ne contient QUE le Référentiel : si cette
        // valeur exacte apparaît, l'e-mail secondaire n'a pas été ajouté ici
        // (il est ajouté séparément à l'envoi, voir CampaignInvitationService).
        ->assertSee('value="equipe@interne.test"', escape: false);
});

it('crée une campagne mélangeant deux périodes, chaque fournisseur gardant sa propre période', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplierA = Supplier::factory()->create(['unified_name' => 'A']);
    $supplierB = Supplier::factory()->create(['unified_name' => 'B']);
    SupplierContact::factory()->create(['supplier_id' => $supplierA->id]);
    SupplierContact::factory()->create(['supplier_id' => $supplierB->id]);

    $lineA = seedCampaignBalanceLine($entity, '2025-11', $user, '401A00000000', $supplierA->id, 10000);
    $lineB = seedCampaignBalanceLine($entity, '2025-12', $user, '401B00000000', $supplierB->id, 20000);

    $this->actingAs($user)->post(route('campaigns.store'), [
        'line_ids' => [$lineA->id, $lineB->id],
        'cutoff_date' => '2025-12-31',
        'due_date' => '2026-01-31',
    ])->assertRedirect();

    $campaign = Campaign::first();
    $requestsBySupplier = CirculationRequest::where('campaign_id', $campaign->id)->get()->keyBy('supplier_id');

    expect($requestsBySupplier)->toHaveCount(2)
        ->and($requestsBySupplier[$supplierA->id]->period)->toBe('2025-11')
        ->and($requestsBySupplier[$supplierB->id]->period)->toBe('2025-12');
});

it('applique une adresse « à » différente par fournisseur dans un même lot, sans mélanger les liens', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplierA = Supplier::factory()->create(['unified_name' => 'A']);
    $supplierB = Supplier::factory()->create(['unified_name' => 'B']);
    SupplierContact::factory()->create(['supplier_id' => $supplierA->id, 'email' => 'a@interne.test', 'role' => 'primary']);
    SupplierContact::factory()->create(['supplier_id' => $supplierB->id, 'email' => 'b@interne.test', 'role' => 'primary']);

    $lineA = seedCampaignBalanceLine($entity, '2025-12', $user, '401A00000000', $supplierA->id, 10000);
    $lineB = seedCampaignBalanceLine($entity, '2025-12', $user, '401B00000000', $supplierB->id, 20000);

    $this->actingAs($user)->post(route('campaigns.store'), [
        'line_ids' => [$lineA->id, $lineB->id],
        'cutoff_date' => '2025-12-31',
        'due_date' => '2026-01-31',
        'to_overrides' => [
            $lineA->id => 'override-a@interne.test',
            $lineB->id => 'override-b@interne.test',
        ],
    ])->assertRedirect();

    Mail::assertSent(\App\Mail\CirculationInvitationMail::class, function (\App\Mail\CirculationInvitationMail $mail) {
        return $mail->hasTo('override-a@interne.test');
    });

    Mail::assertSent(\App\Mail\CirculationInvitationMail::class, function (\App\Mail\CirculationInvitationMail $mail) {
        return $mail->hasTo('override-b@interne.test');
    });
});

it('rejette une sélection vide', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('campaigns.preview'), [
        'line_ids' => [],
        'cutoff_date' => '2025-12-31',
        'due_date' => '2026-01-31',
    ])->assertInvalid('line_ids');
});

it('crée deux demandes séparées quand deux lignes sélectionnées visent la même entité du même fournisseur', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    SupplierContact::factory()->create(['supplier_id' => $supplier->id]);

    $lineA = seedCampaignBalanceLine($entity, '2025-12', $user, '401A00000000', $supplier->id, 10000);
    $lineB = seedCampaignBalanceLine($entity, '2025-12', $user, '401B00000000', $supplier->id, 20000);

    $this->actingAs($user)->post(route('campaigns.store'), [
        'line_ids' => [$lineA->id, $lineB->id],
        'cutoff_date' => '2025-12-31',
        'due_date' => '2026-01-31',
    ])->assertRedirect();

    $campaign = Campaign::first();
    $requests = CirculationRequest::where('campaign_id', $campaign->id)->get();

    // Jamais fusionnées ni additionnées : chaque ligne en double reçoit sa
    // propre demande (son propre lien), même entité/fournisseur/période.
    expect($requests)->toHaveCount(2)
        ->and($requests->pluck('token_hash')->unique())->toHaveCount(2);

    $snapshots = $requests->flatMap->lines->pluck('book_balance_snapshot')->sort()->values()->all();
    expect($snapshots)->toBe([10000, 20000]);
});

it('annule entièrement la création de la campagne si l\'envoi des invitations échoue', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    SupplierContact::factory()->create(['supplier_id' => $supplier->id]);

    $line = seedCampaignBalanceLine($entity, '2025-12', $user, '401A00000000', $supplier->id, 10000);

    // Simule une panne d'envoi (ex. clé Resend invalide) : plus de
    // campagne/demande orpheline au statut "draft" en base, tout doit être
    // annulé par la transaction qui englobe création + envoi.
    $this->mock(\App\Services\Campaign\CampaignInvitationService::class, function ($mock) {
        $mock->shouldReceive('sendForCampaign')->andThrow(new \Exception('Panne Resend simulée'));
    });

    $this->actingAs($user)->post(route('campaigns.store'), [
        'line_ids' => [$line->id],
        'cutoff_date' => '2025-12-31',
        'due_date' => '2026-01-31',
    ])->assertStatus(500);

    expect(Campaign::count())->toBe(0)
        ->and(CirculationRequest::count())->toBe(0)
        ->and(AuditLog::where('action', 'campaign.created')->count())->toBe(0);
});

it('modifie le montant d\'une ligne de balance depuis l\'écran de création de campagne', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $import = BalanceImport::factory()->create(['entity_id' => $entity->id, 'period' => '2026-07', 'imported_by' => $user->id]);
    $line = BalanceLine::factory()->create([
        'import_id' => $import->id,
        'supplier_id' => $supplier->id,
        'signed_balance' => 15000,
    ]);

    $this->actingAs($user)
        ->put(route('balances.lines.update', $line), ['signed_balance' => '250,00'])
        ->assertRedirect();

    expect($line->refresh()->signed_balance)->toBe(25000);
});

it('refuse de modifier une ligne de balance avec un montant mal formé', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $import = BalanceImport::factory()->create(['entity_id' => $entity->id, 'period' => '2026-07', 'imported_by' => $user->id]);
    $line = BalanceLine::factory()->create([
        'import_id' => $import->id,
        'supplier_id' => $supplier->id,
        'signed_balance' => 15000,
    ]);

    $this->actingAs($user)
        ->put(route('balances.lines.update', $line), ['signed_balance' => 'abc'])
        ->assertInvalid('signed_balance');
});

it('supprime une ligne de balance depuis l\'écran de création de campagne', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create();
    $import = BalanceImport::factory()->create(['entity_id' => $entity->id, 'period' => '2026-07', 'imported_by' => $user->id]);
    $line = BalanceLine::factory()->create([
        'import_id' => $import->id,
        'supplier_id' => $supplier->id,
        'signed_balance' => 15000,
    ]);

    $this->actingAs($user)
        ->delete(route('balances.lines.destroy', $line))
        ->assertRedirect();

    expect(BalanceLine::find($line->id))->toBeNull();
});

it('redirige les lignes de balance vers la connexion pour un visiteur anonyme', function () {
    $import = BalanceImport::factory()->create();
    $line = BalanceLine::factory()->create(['import_id' => $import->id]);

    $this->put(route('balances.lines.update', $line), ['signed_balance' => '100,00'])->assertRedirect(route('login'));
    $this->delete(route('balances.lines.destroy', $line))->assertRedirect(route('login'));
});

it('lors d\'une campagne groupée, ne met jamais en copie l\'e-mail secondaire d\'un autre fournisseur', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create();

    $supplierA = Supplier::factory()->create(['unified_name' => 'A']);
    SupplierContact::factory()->create(['supplier_id' => $supplierA->id, 'email' => 'contactA@test.test', 'role' => 'primary']);
    SupplierContact::factory()->create(['supplier_id' => $supplierA->id, 'email' => 'secondaireA@test.test', 'role' => 'secondary']);

    $supplierB = Supplier::factory()->create(['unified_name' => 'B']);
    SupplierContact::factory()->create(['supplier_id' => $supplierB->id, 'email' => 'contactB@test.test', 'role' => 'primary']);
    SupplierContact::factory()->create(['supplier_id' => $supplierB->id, 'email' => 'secondaireB@test.test', 'role' => 'secondary']);

    $lineA = seedCampaignBalanceLine($entity, '2025-12', $user, '401A00000000', $supplierA->id, 10000);
    $lineB = seedCampaignBalanceLine($entity, '2025-12', $user, '401B00000000', $supplierB->id, 20000);

    $this->actingAs($user)->post(route('campaigns.store'), [
        'line_ids' => [$lineA->id, $lineB->id],
        'cutoff_date' => '2025-12-31',
        'due_date' => '2026-01-31',
    ]);

    Mail::assertSent(\App\Mail\CirculationInvitationCcNoticeMail::class, function (\App\Mail\CirculationInvitationCcNoticeMail $mail) {
        return $mail->hasTo('secondaireA@test.test') && $mail->primaryEmail === 'contactA@test.test';
    });

    Mail::assertSent(\App\Mail\CirculationInvitationCcNoticeMail::class, function (\App\Mail\CirculationInvitationCcNoticeMail $mail) {
        return $mail->hasTo('secondaireB@test.test') && $mail->primaryEmail === 'contactB@test.test';
    });

    // Aucun e-mail d'avis "en copie" du fournisseur A n'est adressé à
    // l'e-mail secondaire du fournisseur B, ni l'inverse (isolation par lot).
    Mail::assertNotSent(\App\Mail\CirculationInvitationCcNoticeMail::class, function (\App\Mail\CirculationInvitationCcNoticeMail $mail) {
        return $mail->hasTo('secondaireB@test.test') && $mail->primaryEmail === 'contactA@test.test';
    });

    Mail::assertNotSent(\App\Mail\CirculationInvitationCcNoticeMail::class, function (\App\Mail\CirculationInvitationCcNoticeMail $mail) {
        return $mail->hasTo('secondaireA@test.test') && $mail->primaryEmail === 'contactB@test.test';
    });
});
