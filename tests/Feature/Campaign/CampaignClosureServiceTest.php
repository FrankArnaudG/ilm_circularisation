<?php

use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Services\Campaign\CampaignClosureService;
use Illuminate\Validation\ValidationException;

function createOpenCampaignWithLineStatus(string $lineStatus): Campaign
{
    $campaign = Campaign::factory()->create(['status' => 'open']);
    $request = CirculationRequest::factory()->create(['campaign_id' => $campaign->id]);
    CirculationLine::factory()->create(['request_id' => $request->id, 'status' => $lineStatus]);

    return $campaign;
}

it('clôture une campagne dont toutes les lignes sont réciproques ou justifiées', function () {
    $campaign = createOpenCampaignWithLineStatus('RECIPROQUE');

    app(CampaignClosureService::class)->close($campaign);

    expect($campaign->refresh()->status)->toBe('closed');
});

it('clôture une campagne dont les lignes sont validées', function () {
    $campaign = createOpenCampaignWithLineStatus('VALIDE');

    app(CampaignClosureService::class)->close($campaign);

    expect($campaign->refresh()->status)->toBe('closed');
});

it('refuse de clôturer si une ligne reste en attente de réponse', function () {
    $campaign = createOpenCampaignWithLineStatus('ENVOYE');

    expect(fn () => app(CampaignClosureService::class)->close($campaign))
        ->toThrow(ValidationException::class);

    expect($campaign->refresh()->status)->toBe('open');
});

it('refuse de clôturer si une ligne reste en écart à justifier', function () {
    $campaign = createOpenCampaignWithLineStatus('ECART_A_JUSTIFIER');

    expect(fn () => app(CampaignClosureService::class)->close($campaign))
        ->toThrow(ValidationException::class);
});

it('refuse de clôturer une campagne déjà clôturée', function () {
    $campaign = createOpenCampaignWithLineStatus('RECIPROQUE');
    $campaign->update(['status' => 'closed']);

    expect(fn () => app(CampaignClosureService::class)->close($campaign))
        ->toThrow(ValidationException::class);
});

it('refuse de clôturer une campagne encore en brouillon', function () {
    $campaign = Campaign::factory()->create(['status' => 'draft']);

    expect(fn () => app(CampaignClosureService::class)->close($campaign))
        ->toThrow(ValidationException::class);
});
