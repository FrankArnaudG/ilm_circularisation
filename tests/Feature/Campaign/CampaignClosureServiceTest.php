<?php

use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Services\Campaign\CampaignClosureService;

function createOpenCampaignWithLineStatus(string $lineStatus): Campaign
{
    $campaign = Campaign::factory()->create(['status' => 'open']);
    $request = CirculationRequest::factory()->create(['campaign_id' => $campaign->id]);
    CirculationLine::factory()->create(['request_id' => $request->id, 'status' => $lineStatus]);

    return $campaign;
}

it('clôture une campagne dont toutes les lignes sont réciproques ou justifiées', function () {
    $campaign = createOpenCampaignWithLineStatus('RECIPROQUE');

    $closed = app(CampaignClosureService::class)->closeIfReady($campaign);

    expect($closed)->toBeTrue();
    expect($campaign->refresh()->status)->toBe('closed');
});

it('clôture une campagne dont les lignes sont validées', function () {
    $campaign = createOpenCampaignWithLineStatus('VALIDE');

    $closed = app(CampaignClosureService::class)->closeIfReady($campaign);

    expect($closed)->toBeTrue();
    expect($campaign->refresh()->status)->toBe('closed');
});

it('ne clôture pas si une ligne reste en attente de réponse', function () {
    $campaign = createOpenCampaignWithLineStatus('ENVOYE');

    $closed = app(CampaignClosureService::class)->closeIfReady($campaign);

    expect($closed)->toBeFalse();
    expect($campaign->refresh()->status)->toBe('open');
});

it('ne clôture pas si une ligne reste en écart à justifier', function () {
    $campaign = createOpenCampaignWithLineStatus('ECART_A_JUSTIFIER');

    $closed = app(CampaignClosureService::class)->closeIfReady($campaign);

    expect($closed)->toBeFalse();
    expect($campaign->refresh()->status)->toBe('open');
});

it('ne touche pas une campagne déjà clôturée', function () {
    $campaign = createOpenCampaignWithLineStatus('RECIPROQUE');
    $campaign->update(['status' => 'closed']);

    $closed = app(CampaignClosureService::class)->closeIfReady($campaign);

    expect($closed)->toBeFalse();
    expect($campaign->refresh()->status)->toBe('closed');
});

it('ne clôture pas une campagne encore en brouillon', function () {
    $campaign = Campaign::factory()->create(['status' => 'draft']);

    $closed = app(CampaignClosureService::class)->closeIfReady($campaign);

    expect($closed)->toBeFalse();
    expect($campaign->refresh()->status)->toBe('draft');
});
