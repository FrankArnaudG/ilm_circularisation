<?php

use App\Models\Campaign;
use App\Models\CirculationRequest;
use App\Models\Supplier;
use App\Models\User;

it('liste les campagnes pour un utilisateur connecté', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['period' => '2026-12', 'status' => 'open']);

    $this->actingAs($user)
        ->get(route('campaigns.index'))
        ->assertOk()
        ->assertSee('Circularisation')
        ->assertSee($campaign->status);
});

it('affiche le(s) fournisseur(s) à la place de la période, avec des points de suspension pour un lot', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['period' => '2026-12', 'status' => 'open']);

    foreach (['A', 'B', 'C', 'D'] as $name) {
        CirculationRequest::factory()->create([
            'campaign_id' => $campaign->id,
            'supplier_id' => Supplier::factory()->create(['unified_name' => $name])->id,
            'period' => '2026-12',
        ]);
    }

    $this->actingAs($user)
        ->get(route('campaigns.index'))
        ->assertOk()
        ->assertSee('A, B, C…', escape: false)
        ->assertDontSee('2026-12');
});

it('affiche un message quand aucune campagne n\'existe', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('campaigns.index'))
        ->assertOk()
        ->assertSee('Aucune campagne pour l', escape: false);
});

it('redirige un invité vers la connexion', function () {
    $this->get(route('campaigns.index'))->assertRedirect(route('login'));
});

it('n\'affiche par défaut que les campagnes ouvertes', function () {
    $user = User::factory()->create();
    $open = Campaign::factory()->create(['period' => '2026-01', 'status' => 'open']);
    CirculationRequest::factory()->create([
        'campaign_id' => $open->id,
        'supplier_id' => Supplier::factory()->create(['unified_name' => 'Ouverte SARL'])->id,
        'period' => '2026-01',
    ]);

    $closed = Campaign::factory()->create(['period' => '2026-02', 'status' => 'closed']);
    CirculationRequest::factory()->create([
        'campaign_id' => $closed->id,
        'supplier_id' => Supplier::factory()->create(['unified_name' => 'Cloturee SARL'])->id,
        'period' => '2026-02',
    ]);

    $response = $this->actingAs($user)->get(route('campaigns.index'))->assertOk();

    $response->assertSee('Ouverte SARL');
    $response->assertDontSee('Cloturee SARL');
});

it('affiche les campagnes clôturées quand le filtre statut est "closed"', function () {
    $user = User::factory()->create();
    $open = Campaign::factory()->create(['period' => '2026-01', 'status' => 'open']);
    CirculationRequest::factory()->create([
        'campaign_id' => $open->id,
        'supplier_id' => Supplier::factory()->create(['unified_name' => 'Ouverte SARL'])->id,
        'period' => '2026-01',
    ]);

    $closed = Campaign::factory()->create(['period' => '2026-02', 'status' => 'closed']);
    CirculationRequest::factory()->create([
        'campaign_id' => $closed->id,
        'supplier_id' => Supplier::factory()->create(['unified_name' => 'Cloturee SARL'])->id,
        'period' => '2026-02',
    ]);

    $response = $this->actingAs($user)
        ->get(route('campaigns.index', ['status' => 'closed']))
        ->assertOk();

    $response->assertDontSee('Ouverte SARL');
    $response->assertSee('Cloturee SARL');
});

it('filtre les campagnes par fournisseur', function () {
    $user = User::factory()->create();
    $matching = Campaign::factory()->create(['period' => '2026-01', 'status' => 'open']);
    CirculationRequest::factory()->create([
        'campaign_id' => $matching->id,
        'supplier_id' => Supplier::factory()->create(['unified_name' => 'Acme Corp'])->id,
        'period' => '2026-01',
    ]);

    $other = Campaign::factory()->create(['period' => '2026-02', 'status' => 'open']);
    CirculationRequest::factory()->create([
        'campaign_id' => $other->id,
        'supplier_id' => Supplier::factory()->create(['unified_name' => 'Autre Fournisseur'])->id,
        'period' => '2026-02',
    ]);

    $response = $this->actingAs($user)
        ->get(route('campaigns.index', ['supplier' => 'Acme']))
        ->assertOk();

    $response->assertSee('Acme Corp');
    $response->assertDontSee('Autre Fournisseur');
});
