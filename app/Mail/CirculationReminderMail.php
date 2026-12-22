<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CirculationReminderMail extends Mailable
{
    use SerializesModels;

    /**
     * Même règle que l'invitation initiale (CLAUDE.md §4) : le solde
     * comptable interne n'est jamais transmis au fournisseur. Pas de date
     * limite rappelée dans la relance (décision produit) : l'échéance n'est
     * communiquée qu'à l'invitation initiale.
     *
     * @param  array<int, string>  $entityNames
     */
    public function __construct(
        public string $supplierName,
        public array $entityNames,
        public string $portalUrl,
        public ?string $customSubject = null,
        public ?string $customMessage = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->customSubject ?: 'Rappel : confirmation de solde fournisseur',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.circulation-reminder',
            with: [
                'supplierName' => $this->supplierName,
                'entityNames' => $this->entityNames,
                'portalUrl' => $this->portalUrl,
                'customMessage' => $this->customMessage,
            ],
        );
    }
}
