<?php

use App\Models\Campaign;
use App\Models\CirculationRequest;
use App\Models\Supplier;
use App\Models\User;

it('liste les campagnes pour un utilisateur connecté', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['period' => '2026-12']);

    $this->actingAs($user)
        ->get(route('campaigns.index'))
        ->assertOk()
        ->assertSee('Circularisation')
        ->assertSee($campaign->status);
});

it('affiche le(s) fournisseur(s) à la place de la période, avec des points de suspension pour un lot', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['period' => '2026-12']);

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
