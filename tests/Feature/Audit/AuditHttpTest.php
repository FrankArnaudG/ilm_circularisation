<?php

use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\User;

it('affiche le journal d\'audit pour un admin', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $campaign = Campaign::factory()->create();

    AuditLog::create([
        'user_id' => $user->id,
        'action' => 'campaign.created',
        'object_type' => Campaign::class,
        'object_id' => $campaign->id,
        'before' => null,
        'after' => ['status' => 'draft'],
        'at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('audit.index'))
        ->assertOk()
        ->assertSee('campaign.created')
        ->assertSee($user->name);
});

it('redirige un invité vers la connexion', function () {
    $this->get(route('audit.index'))->assertRedirect(route('login'));
});

it('refuse l\'accès à un agent', function () {
    $agent = User::factory()->create(['role' => 'agent']);

    $this->actingAs($agent)
        ->get(route('audit.index'))
        ->assertForbidden();
});

it('filtre par action', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $campaign = Campaign::factory()->create();

    AuditLog::create(['user_id' => $user->id, 'action' => 'campaign.created', 'object_type' => Campaign::class, 'object_id' => $campaign->id, 'at' => now()]);
    AuditLog::create(['user_id' => $user->id, 'action' => 'campaign.closed', 'object_type' => Campaign::class, 'object_id' => $campaign->id, 'at' => now()]);

    $response = $this->actingAs($user)->get(route('audit.index', ['action' => 'campaign.closed']));

    $response->assertOk();
    expect($response->viewData('entries'))->toHaveCount(1);
});
