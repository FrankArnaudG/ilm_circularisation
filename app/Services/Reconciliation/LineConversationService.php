<?php

namespace App\Services\Reconciliation;

use App\Mail\LineMessageMail;
use App\Mail\LineMessageReceivedMail;
use App\Models\CirculationLine;
use App\Models\CirculationLineMessage;
use App\Models\CirculationLineMessageAttachment;
use App\Models\File;
use App\Models\User;
use App\Services\Campaign\TokenGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Ticket de conversation par mail sur un écart (en plus, jamais à la place,
 * des actions Expliquer/Non expliqué — voir ReconciliationController).
 * Conversation continue : chaque nouvel envoi interne régénère le token
 * d'accès (CLAUDE.md §13, le jeton en clair n'est jamais conservé), mais
 * l'historique complet des messages reste rattaché à la ligne, pas au
 * jeton.
 */
class LineConversationService
{
    private const ALLOWED_MIMES = [
        'application/pdf',
        'text/csv',
        'text/plain',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'image/png',
        'image/jpeg',
    ];

    /**
     * @param  array<int, UploadedFile>  $attachments
     */
    public function sendMessage(
        CirculationLine $line,
        User $author,
        string $toEmail,
        string $subject,
        string $body,
        array $attachments = [],
    ): CirculationLineMessage {
        $line->loadMissing('request.supplier', 'entity');

        $message = CirculationLineMessage::create([
            'line_id' => $line->id,
            'sender' => 'interne',
            'author_user_id' => $author->id,
            'body' => $body,
        ]);

        $this->attachFiles($message, $attachments, $line);

        $token = TokenGenerator::generate();
        $line->update(['conversation_token_hash' => $token->hash]);

        Mail::to($toEmail)->send(new LineMessageMail(
            supplierName: $line->request->supplier->unified_name,
            mailSubject: $subject,
            body: $body,
            conversationUrl: URL::to('/conversation/'.$token->plain),
        ));

        return $message;
    }

    /**
     * @param  array<int, UploadedFile>  $attachments
     */
    public function reply(string $token, string $body, array $attachments = []): CirculationLine
    {
        $line = $this->findByToken($token);

        if ($line === null) {
            throw ValidationException::withMessages([
                'token' => 'Ce lien de conversation n\'existe pas ou a expiré.',
            ]);
        }

        $message = CirculationLineMessage::create([
            'line_id' => $line->id,
            'sender' => 'fournisseur',
            'author_user_id' => null,
            'body' => $body,
        ]);

        $this->attachFiles($message, $attachments, $line);

        // Même principe que PortalController::store() : la réponse du
        // fournisseur est déjà enregistrée ci-dessus, un échec de cette
        // notification interne ne doit jamais faire planter sa page.
        try {
            Mail::to(config('mail.internal_notification_email'))->send(new LineMessageReceivedMail(
                supplierName: $line->request->supplier->unified_name,
                entityName: $line->entity->name,
                conversationUrl: route('reconciliation.index', ['request_id' => $line->request_id]),
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return $line;
    }

    public function findByToken(string $token): ?CirculationLine
    {
        return CirculationLine::with(['request.supplier', 'entity', 'messages.attachments.file', 'messages.author'])
            ->where('conversation_token_hash', TokenGenerator::hash($token))
            ->first();
    }

    /**
     * @param  array<int, UploadedFile>  $attachments
     */
    private function attachFiles(CirculationLineMessage $message, array $attachments, CirculationLine $line): void
    {
        foreach ($attachments as $attachment) {
            $file = $this->storeAttachment($attachment, $line);

            CirculationLineMessageAttachment::create([
                'message_id' => $message->id,
                'file_id' => $file->id,
            ]);
        }
    }

    private function storeAttachment(UploadedFile $uploadedFile, CirculationLine $line): File
    {
        $mime = $uploadedFile->getMimeType();

        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'file' => 'Format de fichier non autorisé.',
            ]);
        }

        $extension = $uploadedFile->getClientOriginalExtension() ?: $uploadedFile->extension();
        $storageKey = $uploadedFile->storeAs('Conversations/'.$line->id, uniqid('msg_', true).'.'.$extension, 'local');

        return File::create([
            'storage_key' => $storageKey,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'normalized_name' => basename($storageKey),
            'mime' => $mime,
            'size' => $uploadedFile->getSize(),
            'checksum' => hash_file('sha256', $uploadedFile->getRealPath()),
            'scan_status' => 'not_scanned',
        ]);
    }
}
