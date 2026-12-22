<?php

use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Models\Supplier;
use App\Models\User;

it('télécharge le PDF de synthèse de la campagne', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['period' => '2025-12']);
    $request = CirculationRequest::factory()->create(['campaign_id' => $campaign->id, 'supplier_id' => Supplier::factory()->create()->id]);
    CirculationLine::factory()->create(['request_id' => $request->id, 'status' => 'RECIPROQUE']);

    $response = $this->actingAs($user)->get(route('campaigns.export.pdf', $campaign));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
    expect(AuditLog::where('action', 'campaign.exported')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('télécharge l\'Excel détaillé de la campagne', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['period' => '2025-12']);
    $request = CirculationRequest::factory()->create(['campaign_id' => $campaign->id, 'supplier_id' => Supplier::factory()->create()->id]);
    CirculationLine::factory()->create(['request_id' => $request->id, 'status' => 'RECIPROQUE']);

    $response = $this->actingAs($user)->get(route('campaigns.export.excel', $campaign));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('spreadsheetml');
});

it('redirige un invité vers la connexion pour les exports', function () {
    $campaign = Campaign::factory()->create();

    $this->get(route('campaigns.export.pdf', $campaign))->assertRedirect(route('login'));
    $this->get(route('campaigns.export.excel', $campaign))->assertRedirect(route('login'));
});
