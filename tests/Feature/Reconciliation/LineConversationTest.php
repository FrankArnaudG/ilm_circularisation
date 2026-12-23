<?php

use App\Mail\LineMessageMail;
use App\Mail\LineMessageReceivedMail;
use App\Models\CirculationLine;
use App\Models\CirculationLineMessage;
use App\Models\CirculationLineMessageAttachment;
use App\Models\CirculationRequest;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Campaign\TokenGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

function createLineForConversation(string $status = 'ECART_A_JUSTIFIER'): CirculationLine
{
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI '.\Illuminate\Support\Str::random(6)]);
    $entity = Entity::factory()->create(['name' => 'ECOGWADA '.\Illuminate\Support\Str::random(6)]);

    return CirculationLine::factory()->create([
        'entity_id' => $entity->id,
        'status' => $status,
        'request_id' => CirculationRequest::factory()->create(['supplier_id' => $supplier->id])->id,
    ]);
}

it('affiche le bouton envoyer un mail sur une ligne à justifier', function () {
    $user = User::factory()->create();
    $line = createLineForConversation();

    $this->actingAs($user)
        ->get(route('reconciliation.index'))
        ->assertOk()
        ->assertSee('Envoyer un mail');
});

it('n\'affiche le bouton « voir la conversation » que s\'il y a déjà des messages', function () {
    $user = User::factory()->create();
    $lineSansMessage = createLineForConversation();
    $lineAvecMessage = createLineForConversation();

    CirculationLineMessage::create([
        'line_id' => $lineAvecMessage->id,
        'sender' => 'interne',
        'author_user_id' => $user->id,
        'body' => 'Pouvez-vous préciser ce montant ?',
    ]);

    $response = $this->actingAs($user)
        ->get(route('reconciliation.index'))
        ->assertOk();

    $response->assertSee('Voir la conversation par mail (1)');
    expect(substr_count($response->getContent(), 'Voir la conversation par mail'))->toBe(1);
});

it('envoie un mail au fournisseur et régénère le token de conversation', function () {
    Mail::fake();

    $user = User::factory()->create();
    $line = createLineForConversation();

    $response = $this->actingAs($user)->post(route('reconciliation.message.send', $line), [
        'to_email' => 'contact@fournisseur.example',
        'subject' => 'Précision demandée',
        'message' => 'Pouvez-vous préciser ce montant ?',
    ]);

    $response->assertRedirect(route('reconciliation.index', ['request_id' => $line->request_id]));

    Mail::assertSent(LineMessageMail::class, fn ($mail) => $mail->hasTo('contact@fournisseur.example'));

    expect(CirculationLineMessage::where('line_id', $line->id)->where('sender', 'interne')->count())->toBe(1);

    $line->refresh();
    expect($line->conversation_token_hash)->not->toBeNull();
});

it('affiche le fil de conversation via le lien public', function () {
    $line = createLineForConversation();
    $token = TokenGenerator::generate();
    $line->update(['conversation_token_hash' => $token->hash]);

    CirculationLineMessage::create([
        'line_id' => $line->id,
        'sender' => 'interne',
        'author_user_id' => User::factory()->create()->id,
        'body' => 'Bonjour, pouvez-vous préciser ce montant ?',
    ]);

    $this->get(route('line-conversation.show', $token->plain))
        ->assertOk()
        ->assertSee('Bonjour, pouvez-vous préciser ce montant ?');
});

it('affiche un lien invalide pour un token de conversation inconnu', function () {
    $this->get(route('line-conversation.show', 'jeton-inconnu'))
        ->assertNotFound()
        ->assertSee('Lien invalide');
});

it('permet au fournisseur de répondre et notifie en interne sans bloquer sa page', function () {
    Mail::fake();

    $line = createLineForConversation();
    $token = TokenGenerator::generate();
    $line->update(['conversation_token_hash' => $token->hash]);

    $response = $this->post(route('line-conversation.store', $token->plain), [
        'body' => 'Voici notre réponse.',
    ]);

    $response->assertRedirect(route('line-conversation.show', $token->plain));

    expect(CirculationLineMessage::where('line_id', $line->id)->where('sender', 'fournisseur')->count())->toBe(1);

    Mail::assertSent(LineMessageReceivedMail::class);
});

it('permet de joindre plusieurs fichiers à un même mail', function () {
    Mail::fake();

    $user = User::factory()->create();
    $line = createLineForConversation();

    $response = $this->actingAs($user)->post(route('reconciliation.message.send', $line), [
        'to_email' => 'contact@fournisseur.example',
        'subject' => 'Précision demandée',
        'message' => 'Merci de joindre vos deux relevés.',
        'attachments' => [
            UploadedFile::fake()->create('releve1.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->create('releve2.pdf', 10, 'application/pdf'),
        ],
    ]);

    $response->assertRedirect(route('reconciliation.index', ['request_id' => $line->request_id]));

    $message = CirculationLineMessage::where('line_id', $line->id)->where('sender', 'interne')->firstOrFail();
    expect(CirculationLineMessageAttachment::where('message_id', $message->id)->count())->toBe(2);
});

it('garde les boutons expliquer et non expliqué disponibles même après un mail envoyé', function () {
    Mail::fake();

    $user = User::factory()->create();
    $line = createLineForConversation();

    $this->actingAs($user)->post(route('reconciliation.message.send', $line), [
        'to_email' => 'contact@fournisseur.example',
        'subject' => 'Précision demandée',
        'message' => 'Pouvez-vous préciser ce montant ?',
    ]);

    $this->actingAs($user)
        ->get(route('reconciliation.index'))
        ->assertOk()
        ->assertSee('Expliquer')
        ->assertSee('Non expliqué');
});
