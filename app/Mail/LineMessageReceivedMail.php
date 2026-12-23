<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notification interne : le fournisseur a répondu dans un ticket de
 * conversation. Même usage que SupplierDeclarationReceivedMail (adresse
 * interne fixe, voir config/mail.php).
 */
class LineMessageReceivedMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public string $supplierName,
        public string $entityName,
        public string $conversationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Réponse reçue : {$this->supplierName} ({$this->entityName})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.line-message-received',
            with: [
                'supplierName' => $this->supplierName,
                'entityName' => $this->entityName,
                'conversationUrl' => $this->conversationUrl,
            ],
        );
    }
}
