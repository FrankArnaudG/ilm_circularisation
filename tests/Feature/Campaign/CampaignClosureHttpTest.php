<?php

use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Models\User;

it('clôture une campagne ouverte dont toutes les lignes sont pointées', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['status' => 'open']);
    $request = CirculationRequest::factory()->create(['campaign_id' => $campaign->id]);
    CirculationLine::factory()->create(['request_id' => $request->id, 'status' => 'RECIPROQUE']);

    $this->actingAs($user)
        ->post(route('campaigns.close', $campaign))
        ->assertRedirect(route('campaigns.show', $campaign));

    expect($campaign->refresh()->status)->toBe('closed');
    expect(AuditLog::where('action', 'campaign.closed')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('refuse de clôturer via HTTP si des lignes restent bloquantes', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['status' => 'open']);
    $request = CirculationRequest::factory()->create(['campaign_id' => $campaign->id]);
    CirculationLine::factory()->create(['request_id' => $request->id, 'status' => 'ECART_A_JUSTIFIER']);

    $this->actingAs($user)
        ->post(route('campaigns.close', $campaign))
        ->assertSessionHasErrors('status');

    expect($campaign->refresh()->status)->toBe('open');
});

it('redirige un invité vers la connexion', function () {
    $campaign = Campaign::factory()->create(['status' => 'open']);

    $this->post(route('campaigns.close', $campaign))->assertRedirect(route('login'));
});
