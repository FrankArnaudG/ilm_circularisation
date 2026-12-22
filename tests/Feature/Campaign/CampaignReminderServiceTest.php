<?php

use App\Mail\CirculationReminderMail;
use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\SupplierContact;
use App\Services\Campaign\CampaignReminderService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

function createPendingRequest(array $campaignAttributes = [], int $reminderCount = 0, ?Carbon $firstSentAt = null): CirculationRequest
{
    $campaign = Campaign::factory()->create(array_merge(['status' => 'open'], $campaignAttributes));
    $supplier = Supplier::factory()->create();
    SupplierContact::factory()->create(['supplier_id' => $supplier->id, 'email' => 'primaire@fournisseur.test', 'role' => 'primary']);

    $request = CirculationRequest::factory()->create([
        'campaign_id' => $campaign->id,
        'supplier_id' => $supplier->id,
        'first_sent_at' => $firstSentAt ?? now(),
        'last_sent_at' => $firstSentAt ?? now(),
        'email_status' => 'sent',
        'reminder_count' => $reminderCount,
    ]);

    $entity = Entity::factory()->create();
    CirculationLine::factory()->create(['request_id' => $request->id, 'entity_id' => $entity->id, 'status' => 'ENVOYE']);

    return $request;
}

it('relance maintenant au contact principal et régénère un nouveau token', function () {
    Mail::fake();
    $request = createPendingRequest();
    $previousHash = $request->token_hash;

    app(CampaignReminderService::class)->remindNow($request, toEmail: 'primaire@fournisseur.test');

    Mail::assertSent(CirculationReminderMail::class, function (CirculationReminderMail $mail) {
        return $mail->hasTo('primaire@fournisseur.test');
    });

    $request->refresh();
    expect($request->reminder_count)->toBe(1)
        ->and($request->email_status)->toBe('relance')
        ->and($request->token_hash)->not->toBe($previousHash);
});

it('accepte une adresse saisie librement comme destinataire de la relance', function () {
    Mail::fake();
    $request = createPendingRequest(reminderCount: 1);

    app(CampaignReminderService::class)->remindNow($request, toEmail: 'saisie-libre@exemple.test');

    Mail::assertSent(CirculationReminderMail::class, function (CirculationReminderMail $mail) {
        return $mail->hasTo('saisie-libre@exemple.test');
    });

    expect($request->refresh()->reminder_count)->toBe(2);
});

it('refuse de relancer une demande sans ligne en attente (fournisseur déjà déclaré)', function () {
    $request = createPendingRequest();
    $request->lines()->update(['status' => 'RECIPROQUE']);

    expect(fn () => app(CampaignReminderService::class)->remindNow($request, toEmail: 'primaire@fournisseur.test'))
        ->toThrow(ValidationException::class);
});

it('applique l\'objet et le message personnalisés pour cette relance, sans toucher le modèle par défaut', function () {
    Mail::fake();
    $request = createPendingRequest();

    app(CampaignReminderService::class)->remindNow(
        $request,
        toEmail: 'primaire@fournisseur.test',
        customSubject: 'Objet sur mesure',
        customMessage: 'Message sur mesure pour cette relance.',
    );

    Mail::assertSent(CirculationReminderMail::class, function (CirculationReminderMail $mail) {
        return $mail->envelope()->subject === 'Objet sur mesure'
            && $mail->customMessage === 'Message sur mesure pour cette relance.';
    });
});

it('prévisualise la relance avec le destinataire et le modèle par défaut, sans rien envoyer', function () {
    Mail::fake();
    $request = createPendingRequest();

    $preview = app(CampaignReminderService::class)->previewReminder($request);

    expect($preview['primary_email'])->toBe('primaire@fournisseur.test')
        ->and($preview['subject_simple'])->not->toBeEmpty()
        ->and($preview['message_simple'])->not->toBeEmpty();

    Mail::assertNothingSent();
    expect($request->refresh()->reminder_count)->toBe(0);
});

it('inclut l\'équipe interne du Référentiel dans le Cc pré-rempli de la relance', function () {
    $request = createPendingRequest();
    \App\Models\DefaultCcEmail::create(['email' => 'equipe@interne.test']);

    $preview = app(CampaignReminderService::class)->previewReminder($request);

    expect($preview['default_cc_emails'])->toBe(['equipe@interne.test']);
});

