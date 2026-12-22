<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class CirculationInvitationMail extends Mailable
{
    use SerializesModels;

    /**
     * Le solde comptable interne n'est volontairement jamais transmis : c'est
     * au fournisseur de déclarer son propre solde, que nous comparons ensuite
     * au nôtre (CLAUDE.md §4 — principe de circularisation).
     *
     * @param  array<int, string>  $entityNames
     */
    /**
     * $customSubject/$customMessage : édition ponctuelle saisie juste avant
     * l'envoi (lancement unitaire ou lot sélectionné) — jamais persistée
     * comme nouveau modèle par défaut, seulement appliquée à cet envoi.
     */
    public function __construct(
        public string $supplierName,
        public array $entityNames,
        public string $portalUrl,
        public Carbon $dueDate,
        public ?string $customSubject = null,
        public ?string $customMessage = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->customSubject ?: 'Confirmation de solde fournisseur',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.circulation-invitation',
            with: [
                'supplierName' => $this->supplierName,
                'entityNames' => $this->entityNames,
                'portalUrl' => $this->portalUrl,
                'formattedDueDate' => $this->dueDate->format('d/m/Y'),
                'customMessage' => $this->customMessage,
            ],
        );
    }
}
