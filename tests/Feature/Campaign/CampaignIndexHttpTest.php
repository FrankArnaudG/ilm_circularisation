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
    $open = Campaign::factory()->create(['status' => 'open', 'cutoff_date' => '2026-01-15']);
    $closed = Campaign::factory()->create(['status' => 'closed', 'cutoff_date' => '2026-02-15']);

    $response = $this->actingAs($user)->get(route('campaigns.index'))->assertOk();

    $response->assertSee($open->cutoff_date->format('d/m/Y'));
    $response->assertDontSee($closed->cutoff_date->format('d/m/Y'));
});

it('affiche les campagnes clôturées quand le filtre statut est "closed"', function () {
    $user = User::factory()->create();
    $open = Campaign::factory()->create(['status' => 'open', 'cutoff_date' => '2026-01-15']);
    $closed = Campaign::factory()->create(['status' => 'closed', 'cutoff_date' => '2026-02-15']);

    $response = $this->actingAs($user)
        ->get(route('campaigns.index', ['status' => 'closed']))
        ->assertOk();

    $response->assertDontSee($open->cutoff_date->format('d/m/Y'));
    $response->assertSee($closed->cutoff_date->format('d/m/Y'));
});

it('filtre les campagnes par fournisseur', function () {
    $user = User::factory()->create();
    $matching = Campaign::factory()->create(['status' => 'open', 'cutoff_date' => '2026-01-15']);
    $matchingSupplierId = Supplier::factory()->create(['unified_name' => 'Acme Corp'])->id;
    CirculationRequest::factory()->create([
        'campaign_id' => $matching->id,
        'supplier_id' => $matchingSupplierId,
        'period' => '2026-01',
    ]);

    $other = Campaign::factory()->create(['status' => 'open', 'cutoff_date' => '2026-02-15']);
    CirculationRequest::factory()->create([
        'campaign_id' => $other->id,
        'supplier_id' => Supplier::factory()->create(['unified_name' => 'Autre Fournisseur'])->id,
        'period' => '2026-02',
    ]);

    $response = $this->actingAs($user)
        ->get(route('campaigns.index', ['supplier_id' => $matchingSupplierId]))
        ->assertOk();

    $response->assertSee($matching->cutoff_date->format('d/m/Y'));
    $response->assertDontSee($other->cutoff_date->format('d/m/Y'));
});

it('renvoie uniquement le fragment résultats pour une requête ajax', function () {
    $user = User::factory()->create();
    Campaign::factory()->create(['status' => 'open']);

    $response = $this->actingAs($user)
        ->get(route('campaigns.index'), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk();

    $response->assertDontSee('Créer une campagne');
    $response->assertSee('Voir →', escape: false);
});
