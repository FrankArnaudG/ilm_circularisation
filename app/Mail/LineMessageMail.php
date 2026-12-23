<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mail libre (sans modèle par défaut, rédigé entièrement par l'équipe
 * comptable) ouvrant ou poursuivant un ticket de conversation sur un écart.
 * Même règle que le reste du portail : le solde comptable interne n'est
 * jamais transmis ici (voir mémoire feedback_circularization_no_balance_disclosure).
 */
class LineMessageMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public string $supplierName,
        public string $mailSubject,
        public string $body,
        public string $conversationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.line-message',
            with: [
                'supplierName' => $this->supplierName,
                'body' => $this->body,
                'conversationUrl' => $this->conversationUrl,
            ],
        );
    }
}
