<?php

use App\Models\User;

it('redirige un utilisateur désactivé vers la page d\'attente', function () {
    $user = User::factory()->create(['active' => false]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('account.pending'));
});

it('laisse un utilisateur désactivé accéder à la page d\'attente', function () {
    $user = User::factory()->create(['active' => false]);

    $this->actingAs($user)
        ->get(route('account.pending'))
        ->assertOk();
});

it('laisse un utilisateur désactivé se déconnecter', function () {
    $user = User::factory()->create(['active' => false]);

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});

it('laisse un utilisateur actif accéder normalement au dashboard', function () {
    $user = User::factory()->create(['active' => true]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

it('redirige un utilisateur redevenu actif depuis la page d\'attente vers le dashboard', function () {
    $user = User::factory()->create(['active' => true]);

    $this->actingAs($user)
        ->get(route('account.pending'))
        ->assertRedirect(route('dashboard'));
});
