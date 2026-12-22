<?php

use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Services\Dashboard\DashboardMetricsService;

it('compte les campagnes par statut', function () {
    Campaign::factory()->create(['status' => 'draft']);
    Campaign::factory()->create(['status' => 'open']);
    Campaign::factory()->create(['status' => 'open']);
    Campaign::factory()->create(['status' => 'closed']);

    $summary = app(DashboardMetricsService::class)->summary();

    expect($summary['campaigns_by_status']['draft'])->toBe(1)
        ->and($summary['campaigns_by_status']['open'])->toBe(2)
        ->and($summary['campaigns_by_status']['closed'])->toBe(1);
});

it('compte les lignes de circularisation par statut et le total des écarts à justifier', function () {
    $requestA = CirculationRequest::factory()->create();
    CirculationLine::factory()->create(['request_id' => $requestA->id, 'status' => 'ECART_A_JUSTIFIER', 'gap' => 10150562]);

    $requestB = CirculationRequest::factory()->create();
    CirculationLine::factory()->create(['request_id' => $requestB->id, 'status' => 'ECART_A_JUSTIFIER', 'gap' => -500]);

    $requestC = CirculationRequest::factory()->create();
    CirculationLine::factory()->create(['request_id' => $requestC->id, 'status' => 'RECIPROQUE', 'gap' => 0]);

    $summary = app(DashboardMetricsService::class)->summary();

    expect($summary['lines_by_status']['ECART_A_JUSTIFIER'])->toBe(2)
        ->and($summary['lines_by_status']['RECIPROQUE'])->toBe(1)
        ->and($summary['total_outstanding_gap_cents'])->toBe(10151062);
});

it('liste les campagnes les plus récentes', function () {
    Campaign::factory()->create(['period' => '2025-10']);
    Campaign::factory()->create(['period' => '2025-11']);
    $latest = Campaign::factory()->create(['period' => '2025-12']);

    $summary = app(DashboardMetricsService::class)->summary();

    expect($summary['recent_campaigns']->first()->id)->toBe($latest->id);
});
