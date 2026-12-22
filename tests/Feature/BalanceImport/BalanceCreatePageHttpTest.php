<?php

use App\Models\Entity;
use App\Models\User;

it('affiche le formulaire de création manuelle de balance pour un utilisateur connecté', function () {
    $user = User::factory()->create();
    Entity::factory()->create(['name' => 'ECOGWADA']);

    $this->actingAs($user)
        ->get(route('balances.create'))
        ->assertOk()
        ->assertSee('Ajoute une ligne de balance');
});

it('redirige vers le formulaire de connexion pour un visiteur anonyme', function () {
    $this->get(route('balances.create'))->assertRedirect(route('login'));
});
