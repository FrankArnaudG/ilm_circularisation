<?php

use App\Mail\CirculationReminderMail;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\SupplierContact;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

function createCampaignRequestForHttp(string $lineStatus = 'ENVOYE'): CirculationRequest
{
    $campaign = Campaign::factory()->create(['status' => 'open']);
    $supplier = Supplier::factory()->create();
    SupplierContact::factory()->create(['supplier_id' => $supplier->id, 'role' => 'primary', 'email' => 'contact@fournisseur.test']);

    $request = CirculationRequest::factory()->create([
        'campaign_id' => $campaign->id,
        'supplier_id' => $supplier->id,
        'first_sent_at' => now(),
        'last_sent_at' => now(),
        'email_status' => 'sent',
    ]);

    CirculationLine::factory()->create([
        'request_id' => $request->id,
        'entity_id' => Entity::factory()->create()->id,
        'status' => $lineStatus,
    ]);

    return $request;
}

it('relance une demande depuis l\'écran de la campagne', function () {
    Mail::fake();
    $user = User::factory()->create();
    $circulationRequest = createCampaignRequestForHttp();

    $this->actingAs($user)
        ->post(route('campaigns.remind', $circulationRequest), ['to_email' => 'contact@fournisseur.test'])
        ->assertRedirect(route('campaigns.show', $circulationRequest->campaign_id));

    Mail::assertSent(CirculationReminderMail::class);
    expect($circulationRequest->refresh()->reminder_count)->toBe(1);
    expect(AuditLog::where('action', 'request.reminded')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('refuse de relancer sans adresse e-mail de destination', function () {
    Mail::fake();
    $user = User::factory()->create();
    $circulationRequest = createCampaignRequestForHttp();

    $this->actingAs($user)
        ->post(route('campaigns.remind', $circulationRequest), [])
        ->assertSessionHasErrors('to_email');

    Mail::assertNothingSent();
});

it('accepte une adresse saisie librement comme destinataire de la relance', function () {
    Mail::fake();
    $user = User::factory()->create();
    $circulationRequest = createCampaignRequestForHttp();

    $this->actingAs($user)->post(route('campaigns.remind', $circulationRequest), [
        'to_email' => 'saisie-libre@exemple.test',
    ])->assertRedirect(route('campaigns.show', $circulationRequest->campaign_id));

    Mail::assertSent(CirculationReminderMail::class, function (CirculationReminderMail $mail) {
        return $mail->hasTo('saisie-libre@exemple.test');
    });
});

it('affiche le bouton relancer pour une demande en attente', function () {
    $user = User::factory()->create();
    $circulationRequest = createCampaignRequestForHttp();

    $this->actingAs($user)
        ->get(route('campaigns.show', $circulationRequest->campaign_id))
        ->assertOk()
        ->assertSee('Relancer maintenant');
});

it('prévisualise la relance avec le vrai destinataire avant envoi', function () {
    $user = User::factory()->create();
    $circulationRequest = createCampaignRequestForHttp();

    $this->actingAs($user)
        ->get(route('campaigns.remind.preview', $circulationRequest))
        ->assertOk()
        ->assertSee('contact@fournisseur.test')
        ->assertSee('Envoyer la relance');
});

it('applique l\'objet et le message modifiés sur la page de prévisualisation de relance', function () {
    Mail::fake();
    $user = User::factory()->create();
    $circulationRequest = createCampaignRequestForHttp();

    $this->actingAs($user)->post(route('campaigns.remind', $circulationRequest), [
        'to_email' => 'contact@fournisseur.test',
        'subject' => 'Objet personnalisé pour cette relance',
        'message' => 'Message personnalisé pour cette relance.',
    ])->assertRedirect(route('campaigns.show', $circulationRequest->campaign_id));

    Mail::assertSent(CirculationReminderMail::class, function (CirculationReminderMail $mail) {
        return $mail->envelope()->subject === 'Objet personnalisé pour cette relance'
            && $mail->customMessage === 'Message personnalisé pour cette relance.';
    });
});

it('n\'affiche pas le bouton relancer si la demande est déjà déclarée', function () {
    $user = User::factory()->create();
    $circulationRequest = createCampaignRequestForHttp('RECIPROQUE');

    $this->actingAs($user)
        ->get(route('campaigns.show', $circulationRequest->campaign_id))
        ->assertOk()
        ->assertDontSee('Relancer maintenant')
        ->assertSee('Fournisseur déjà répondu');
});

it('affiche le nombre de relances et leur date sur l\'écran de la campagne', function () {
    Mail::fake();
    $user = User::factory()->create();
    $circulationRequest = createCampaignRequestForHttp();

    $this->actingAs($user)->post(route('campaigns.remind', $circulationRequest), [
        'to_email' => 'contact@fournisseur.test',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('campaigns.remind', $circulationRequest), [
        'to_email' => 'contact@fournisseur.test',
    ])->assertRedirect();

    expect(AuditLog::where('object_type', CirculationRequest::class)->where('object_id', $circulationRequest->id)->where('action', 'request.reminded')->count())->toBe(2);

    $this->actingAs($user)
        ->get(route('campaigns.show', $circulationRequest->campaign_id))
        ->assertOk()
        ->assertSee('2 relance(s)');
});

it('redirige un invité vers la connexion', function () {
    $circulationRequest = createCampaignRequestForHttp();

    $this->post(route('campaigns.remind', $circulationRequest))->assertRedirect(route('login'));
});
