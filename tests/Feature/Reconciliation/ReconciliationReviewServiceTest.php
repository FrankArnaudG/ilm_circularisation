<?php

use App\Models\CirculationLine;
use App\Models\User;
use App\Services\Reconciliation\ReconciliationReviewService;
use Illuminate\Validation\ValidationException;

it('marque un écart comme expliqué avec une note interne', function () {
    $line = CirculationLine::factory()->create(['status' => 'ECART_A_JUSTIFIER']);

    app(ReconciliationReviewService::class)->markExplained($line, 'Virements en transit, confirmés par le fournisseur.');

    $line->refresh();
    expect($line->status)->toBe('ECART_EXPLIQUE')
        ->and($line->internal_note)->toBe('Virements en transit, confirmés par le fournisseur.')
        ->and($line->qualification)->toBe('EXPLIQUE');
});

it('marque un écart comme non expliqué avec une note interne', function () {
    $line = CirculationLine::factory()->create(['status' => 'ECART_A_JUSTIFIER']);

    app(ReconciliationReviewService::class)->markUnexplained($line, 'Aucune pièce justificative reçue.');

    $line->refresh();
    expect($line->status)->toBe('ECART_NON_EXPLIQUE')
        ->and($line->internal_note)->toBe('Aucune pièce justificative reçue.')
        ->and($line->qualification)->toBe('NON_EXPLIQUE');
});

it('refuse d\'expliquer une ligne qui n\'est pas en écart à justifier', function () {
    $line = CirculationLine::factory()->create(['status' => 'RECIPROQUE']);

    expect(fn () => app(ReconciliationReviewService::class)->markExplained($line, 'note'))
        ->toThrow(ValidationException::class);
});

it('valide une ligne réciproque et enregistre qui et quand', function () {
    $user = User::factory()->create();
    $line = CirculationLine::factory()->create(['status' => 'RECIPROQUE']);

    app(ReconciliationReviewService::class)->validate($line, $user);

    $line->refresh();
    expect($line->status)->toBe('VALIDE')
        ->and($line->validated_by)->toBe($user->id)
        ->and($line->validated_at)->not->toBeNull();
});

it('valide une ligne expliquée', function () {
    $user = User::factory()->create();
    $line = CirculationLine::factory()->create(['status' => 'ECART_EXPLIQUE']);

    app(ReconciliationReviewService::class)->validate($line, $user);

    expect($line->refresh()->status)->toBe('VALIDE');
});

it('conserve la qualification (expliqué/non expliqué) après validation', function () {
    $user = User::factory()->create();
    $line = CirculationLine::factory()->create(['status' => 'ECART_A_JUSTIFIER']);

    $service = app(ReconciliationReviewService::class);
    $service->markUnexplained($line, 'Aucune pièce justificative reçue.');
    $service->validate($line->refresh(), $user);

    $line->refresh();
    expect($line->status)->toBe('VALIDE')
        ->and($line->qualification)->toBe('NON_EXPLIQUE');
});

it('refuse de valider une ligne encore en écart à justifier', function () {
    $user = User::factory()->create();
    $line = CirculationLine::factory()->create(['status' => 'ECART_A_JUSTIFIER']);

    expect(fn () => app(ReconciliationReviewService::class)->validate($line, $user))
        ->toThrow(ValidationException::class);
});
