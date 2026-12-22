<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notification interne (CLAUDE.md §5, étape 4) envoyée quand un fournisseur
 * déclare son solde sur le portail public : prévient l'équipe qu'une réponse
 * est arrivée, avec un lien vers la fiche campagne. Ce lien pointe vers une
 * route protégée par l'authentification (voir routes/web.php) : il ne permet
 * donc pas d'accéder aux données sans être connecté.
 */
class SupplierDeclarationReceivedMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public string $supplierName,
        public string $campaignUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Réponse reçue : {$this->supplierName} a déclaré son solde",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.supplier-declaration-received',
            with: [
                'supplierName' => $this->supplierName,
                'campaignUrl' => $this->campaignUrl,
            ],
        );
    }
}
