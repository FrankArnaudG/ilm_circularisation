<?php

use App\Models\AccountMapping;
use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Models\Entity;
use App\Models\User;

it('affiche les indicateurs pour un utilisateur connecté et vérifié', function () {
    $user = User::factory()->create();
    Campaign::factory()->create(['period' => '2025-12', 'status' => 'open']);

    $entity = Entity::factory()->create();
    AccountMapping::factory()->create(['entity_id' => $entity->id, 'supplier_id' => null]);

    $request = CirculationRequest::factory()->create();
    CirculationLine::factory()->create(['request_id' => $request->id, 'status' => 'ECART_A_JUSTIFIER', 'gap' => 10150562]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Tableau de bord')
        ->assertSee('2025-12')
        ->assertSee('101 505,62 €');
});

it('redirige un invité vers la connexion', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});
