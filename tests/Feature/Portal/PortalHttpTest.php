<?php

use App\Mail\SupplierDeclarationReceivedMail;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Models\Entity;
use App\Models\Supplier;
use App\Services\Campaign\TokenGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

function createPublicCirculationRequest(string $plainToken, Carbon $expiresAt, int $toleranceCents = 5): CirculationRequest
{
    $campaign = Campaign::factory()->create(['tolerance_cents' => $toleranceCents]);
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);

    $request = CirculationRequest::factory()->create([
        'campaign_id' => $campaign->id,
        'supplier_id' => $supplier->id,
        'token_hash' => TokenGenerator::hash($plainToken),
        'expires_at' => $expiresAt,
    ]);

    CirculationLine::factory()->create([
        'request_id' => $request->id,
        'entity_id' => $entity->id,
        'book_balance_snapshot' => 15253695,
        'status' => 'ENVOYE',
    ]);

    return $request;
}

it('affiche le formulaire de déclaration sans jamais révéler notre solde', function () {
    $request = createPublicCirculationRequest('plaintoken123', now()->addDays(10));

    $response = $this->get(route('portal.show', 'plaintoken123'));

    $response->assertOk()
        ->assertSee('MCI')
        ->assertSee('ECOGWADA')
        ->assertDontSee('152 536,95 €');

    expect($request->lines->first()->refresh()->status)->toBe('OUVERT');
});

it('refuse un token inconnu', function () {
    $this->get(route('portal.show', 'un-token-qui-n-existe-pas'))->assertNotFound();
});

it('refuse un token expiré', function () {
    createPublicCirculationRequest('expired-token', now()->subDay());

    $this->get(route('portal.show', 'expired-token'))
        ->assertOk()
        ->assertSee('Lien expiré');
});

it('bloque l\'accès au formulaire une fois la ligne déjà déclarée', function () {
    $request = createPublicCirculationRequest('already-declared-token', now()->addDays(10));
    $request->lines()->update(['status' => 'RECIPROQUE']);

    $this->get(route('portal.show', 'already-declared-token'))
        ->assertOk()
        ->assertSee('Déclaration déjà envoyée')
        ->assertDontSee('Envoyer ma déclaration');
});

it('refuse une nouvelle soumission une fois la ligne déjà déclarée', function () {
    Storage::fake('local');
    $request = createPublicCirculationRequest('resubmit-token', now()->addDays(10));
    $line = $request->lines->first();
    $request->lines()->update(['status' => 'RECIPROQUE']);

    $this->post(route('portal.store', 'resubmit-token'), [
        'declarations' => [
            $line->id => [
                'direction' => 'NOUS_DEVONS',
                'amount' => '999,00',
                'file' => UploadedFile::fake()->create('releve.pdf', 10, 'application/pdf'),
            ],
        ],
    ])->assertOk()->assertSee('Déclaration déjà envoyée');

    expect($line->fresh()->declared_amount)->toBeNull();
});

it('enregistre la déclaration du fournisseur et calcule l\'écart', function () {
    Storage::fake('local');
    $request = createPublicCirculationRequest('declare-token', now()->addDays(10));
    $line = $request->lines->first();

    $response = $this->post(route('portal.store', 'declare-token'), [
        'declarations' => [
            $line->id => [
                'direction' => 'NOUS_DEVONS',
                'amount' => '152536,95',
                'file' => UploadedFile::fake()->create('releve.pdf', 100, 'application/pdf'),
            ],
        ],
        'comment' => null,
    ]);

    $response->assertOk()->assertSee('Merci');

    $line->refresh();
    expect($line->status)->toBe('RECIPROQUE')
        ->and($line->gap)->toBe(0)
        ->and($line->file_id)->not->toBeNull();

    expect(AuditLog::where('action', 'line.declared')->where('object_id', $line->id)->whereNull('user_id')->exists())->toBeTrue();
});

it('accepte un montant rond sans partie décimale (ex. "10000")', function () {
    Storage::fake('local');
    $request = createPublicCirculationRequest('round-amount-token', now()->addDays(10));
    $line = $request->lines->first();

    $response = $this->post(route('portal.store', 'round-amount-token'), [
        'declarations' => [
            $line->id => [
                'direction' => 'NOUS_DEVONS',
                'amount' => '10000',
                'file' => UploadedFile::fake()->create('releve.pdf', 100, 'application/pdf'),
            ],
        ],
        'comment' => null,
    ]);

    $response->assertOk()->assertSee('Merci');
    expect($line->refresh()->declared_amount)->toBe(1000000);
});

it('envoie une notification interne quand le fournisseur déclare son solde, avec un lien vers la campagne', function () {
    Storage::fake('local');
    Mail::fake();
    $request = createPublicCirculationRequest('notice-token', now()->addDays(10));
    $line = $request->lines->first();

    $this->post(route('portal.store', 'notice-token'), [
        'declarations' => [
            $line->id => [
                'direction' => 'NOUS_DEVONS',
                'amount' => '152536,95',
                'file' => UploadedFile::fake()->create('releve.pdf', 100, 'application/pdf'),
            ],
        ],
        'comment' => null,
    ])->assertOk();

    Mail::assertSent(SupplierDeclarationReceivedMail::class, function (SupplierDeclarationReceivedMail $mail) use ($request) {
        return $mail->hasTo(config('mail.internal_notification_email'))
            && $mail->supplierName === 'MCI'
            && $mail->campaignUrl === route('reconciliation.index', ['request_id' => $request->id]);
    });
});

it('affiche quand même la confirmation au fournisseur si la notification interne échoue', function () {
    Storage::fake('local');
    $request = createPublicCirculationRequest('notice-failure-token', now()->addDays(10));
    $line = $request->lines->first();

    Mail::shouldReceive('to')
        ->once()
        ->andThrow(new \Symfony\Component\Mime\Exception\LogicException(
            'Un courriel doit comporter un en-tête « À », « Cc » ou « Cci ».'
        ));

    $response = $this->post(route('portal.store', 'notice-failure-token'), [
        'declarations' => [
            $line->id => [
                'direction' => 'NOUS_DEVONS',
                'amount' => '152536,95',
                'file' => UploadedFile::fake()->create('releve.pdf', 100, 'application/pdf'),
            ],
        ],
        'comment' => null,
    ]);

    // La déclaration elle-même reste enregistrée malgré l'échec de la
    // notification interne (ex. INTERNAL_NOTIFICATION_EMAIL vide) : le
    // fournisseur externe ne doit jamais voir une erreur 500 pour un
    // problème qui ne le concerne pas.
    $response->assertOk()->assertSee('Merci');

    $line->refresh();
    expect($line->status)->toBe('RECIPROQUE');
});

it('rejette une déclaration avec un sens de solde invalide', function () {
    $request = createPublicCirculationRequest('bad-direction-token', now()->addDays(10));
    $line = $request->lines->first();

    $this->post(route('portal.store', 'bad-direction-token'), [
        'declarations' => [
            $line->id => ['direction' => 'AUTRE_CHOSE', 'amount' => '100,00'],
        ],
    ])->assertInvalid('declarations.'.$line->id.'.direction');
});

it('rejette une déclaration sans pièce justificative', function () {
    $request = createPublicCirculationRequest('no-file-token', now()->addDays(10));
    $line = $request->lines->first();

    $this->post(route('portal.store', 'no-file-token'), [
        'declarations' => [
            $line->id => ['direction' => 'NOUS_DEVONS', 'amount' => '152536,95'],
        ],
    ])->assertInvalid('declarations.'.$line->id.'.file');
});
