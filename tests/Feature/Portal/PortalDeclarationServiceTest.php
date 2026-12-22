<?php

use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Models\Entity;
use App\Models\Supplier;
use App\Services\Portal\PortalDeclarationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function createCirculationRequestWithLine(int $toleranceCents, int $bookBalanceSnapshot): CirculationLine
{
    $campaign = Campaign::factory()->create(['tolerance_cents' => $toleranceCents]);
    $supplier = Supplier::factory()->create();
    $entity = Entity::factory()->create();

    $request = CirculationRequest::factory()->create([
        'campaign_id' => $campaign->id,
        'supplier_id' => $supplier->id,
    ]);

    return CirculationLine::factory()->create([
        'request_id' => $request->id,
        'entity_id' => $entity->id,
        'book_balance_snapshot' => $bookBalanceSnapshot,
        'status' => 'OUVERT',
    ]);
}

it('marque RECIPROQUE quand la déclaration correspond au solde comptable (dans la tolérance)', function () {
    $line = createCirculationRequestWithLine(toleranceCents: 5, bookBalanceSnapshot: 15253695);

    app(PortalDeclarationService::class)->submit($line->request, [
        $line->id => ['direction' => 'NOUS_DEVONS', 'amount' => '152536,95'],
    ], null);

    $line->refresh();

    expect($line->declared_direction)->toBe('NOUS_DEVONS')
        ->and($line->declared_amount)->toBe(15253695)
        ->and($line->normalized_balance)->toBe(15253695)
        ->and($line->gap)->toBe(0)
        ->and($line->status)->toBe('RECIPROQUE');
});

it('marque ECART_A_JUSTIFIER quand l\'écart dépasse la tolérance', function () {
    $line = createCirculationRequestWithLine(toleranceCents: 5, bookBalanceSnapshot: 25404257);

    app(PortalDeclarationService::class)->submit($line->request, [
        $line->id => ['direction' => 'NOUS_DEVONS', 'amount' => '152536,95'],
    ], 'Virements en transit non reçus côté fournisseur.');

    $line->refresh();

    expect($line->gap)->toBe(10150562)
        ->and($line->status)->toBe('ECART_A_JUSTIFIER')
        ->and($line->comment)->toBe('Virements en transit non reçus côté fournisseur.');
});

it('gère le sens IL_NOUS_DOIT (créance, négatif)', function () {
    $line = createCirculationRequestWithLine(toleranceCents: 5, bookBalanceSnapshot: -3678542);

    app(PortalDeclarationService::class)->submit($line->request, [
        $line->id => ['direction' => 'IL_NOUS_DOIT', 'amount' => '36785,42'],
    ], null);

    $line->refresh();

    expect($line->normalized_balance)->toBe(-3678542)
        ->and($line->gap)->toBe(0)
        ->and($line->status)->toBe('RECIPROQUE');
});

it('gère le sens NUL (aucun solde déclaré)', function () {
    $line = createCirculationRequestWithLine(toleranceCents: 5, bookBalanceSnapshot: 0);

    app(PortalDeclarationService::class)->submit($line->request, [
        $line->id => ['direction' => 'NUL', 'amount' => '0,00'],
    ], null);

    $line->refresh();

    expect($line->normalized_balance)->toBe(0)
        ->and($line->status)->toBe('RECIPROQUE');
});

it('stocke la pièce justificative et l\'attache à la ligne', function () {
    Storage::fake('local');
    $line = createCirculationRequestWithLine(toleranceCents: 5, bookBalanceSnapshot: 15253695);
    $upload = UploadedFile::fake()->create('releve.pdf', 100, 'application/pdf');

    app(PortalDeclarationService::class)->submit($line->request, [
        $line->id => ['direction' => 'NOUS_DEVONS', 'amount' => '152536,95', 'file' => $upload],
    ], null);

    $line->refresh();

    expect($line->file_id)->not->toBeNull()
        ->and($line->file->original_name)->toBe('releve.pdf');

    Storage::disk('local')->assertExists($line->file->storage_key);
});
