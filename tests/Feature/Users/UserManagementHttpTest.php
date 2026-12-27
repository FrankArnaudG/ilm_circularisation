<?php

use App\Models\User;

it('affiche la liste des utilisateurs à un admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['name' => 'Jean Dupont']);

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee('Jean Dupont');
});

it('filtre la liste par nom ou e-mail', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['name' => 'Jean Dupont', 'email' => 'jean@example.com']);
    User::factory()->create(['name' => 'Alice Martin', 'email' => 'alice@example.com']);

    $this->actingAs($admin)
        ->get(route('users.index', ['q' => 'Jean']))
        ->assertOk()
        ->assertSee('Jean Dupont')
        ->assertDontSee('Alice Martin');
});

it('refuse l\'accès à un non-admin', function () {
    $preparer = User::factory()->create(['role' => 'preparer']);

    $this->actingAs($preparer)
        ->get(route('users.index'))
        ->assertForbidden();
});

it('active un compte désactivé et journalise l\'action', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $target = User::factory()->create(['active' => false]);

    $this->actingAs($admin)
        ->patch(route('users.activate', $target))
        ->assertRedirect();

    expect($target->refresh()->active)->toBeTrue();

    $this->assertDatabaseHas('audit_log', [
        'user_id' => $admin->id,
        'action' => 'user.activated',
        'object_id' => $target->id,
    ]);
});

it('désactive un compte actif et journalise l\'action', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $target = User::factory()->create(['active' => true]);

    $this->actingAs($admin)
        ->patch(route('users.deactivate', $target))
        ->assertRedirect();

    expect($target->refresh()->active)->toBeFalse();

    $this->assertDatabaseHas('audit_log', [
        'user_id' => $admin->id,
        'action' => 'user.deactivated',
        'object_id' => $target->id,
    ]);
});

it('empêche un admin de se désactiver lui-même', function () {
    $admin = User::factory()->create(['role' => 'admin', 'active' => true]);

    $this->actingAs($admin)
        ->patch(route('users.deactivate', $admin))
        ->assertSessionHasErrors('user');

    expect($admin->refresh()->active)->toBeTrue();
});
