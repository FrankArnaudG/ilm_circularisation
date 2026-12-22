<?php

use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Carbon;

it('enregistre une action avec l\'utilisateur, l\'objet et l\'état avant/après', function () {
    Carbon::setTestNow('2026-12-13 10:00:00');
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['status' => 'draft']);

    app(AuditLogger::class)->log(
        userId: $user->id,
        action: 'campaign.closed',
        object: $campaign,
        before: ['status' => 'draft'],
        after: ['status' => 'closed'],
    );

    $entry = AuditLog::first();

    expect($entry->user_id)->toBe($user->id)
        ->and($entry->action)->toBe('campaign.closed')
        ->and($entry->object_type)->toBe(Campaign::class)
        ->and($entry->object_id)->toBe($campaign->id)
        ->and($entry->before)->toBe(['status' => 'draft'])
        ->and($entry->after)->toBe(['status' => 'closed'])
        ->and($entry->at->toDateTimeString())->toBe('2026-12-13 10:00:00');

    Carbon::setTestNow();
});

it('accepte un utilisateur nul pour une action anonyme (portail public)', function () {
    $campaign = Campaign::factory()->create();

    app(AuditLogger::class)->log(
        userId: null,
        action: 'line.declared',
        object: $campaign,
    );

    expect(AuditLog::first()->user_id)->toBeNull();
});

it('accepte un avant/après vide par défaut', function () {
    $campaign = Campaign::factory()->create();

    app(AuditLogger::class)->log(userId: null, action: 'campaign.created', object: $campaign);

    $entry = AuditLog::first();
    expect($entry->before)->toBeNull()
        ->and($entry->after)->toBeNull();
});
