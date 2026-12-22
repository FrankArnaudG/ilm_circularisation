<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * Copie d'information envoyée à l'équipe interne (Cc par défaut ou ajoutés
 * ponctuellement) : jamais le même e-mail que celui du fournisseur, et ne
 * contient jamais le lien à usage unique « Déclarer votre solde » (CLAUDE.md
 * §13 — lien strictement personnel), ni dans le texte visible ni dans le
 * code source, puisqu'il s'agit d'un envoi totalement séparé.
 */
class CirculationInvitationCcNoticeMail extends Mailable
{
    use SerializesModels;

    /**
     * @param  array<int, string>  $entityNames
     */
    public function __construct(
        public string $supplierName,
        public array $entityNames,
        public string $primaryEmail,
        public Carbon $dueDate,
        public ?string $customSubject = null,
        public ?string $customMessage = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Copie] '.($this->customSubject ?: 'Confirmation de solde fournisseur'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.circulation-invitation-cc-notice',
            with: [
                'supplierName' => $this->supplierName,
                'entityNames' => $this->entityNames,
                'primaryEmail' => $this->primaryEmail,
                'formattedDueDate' => $this->dueDate->format('d/m/Y'),
                'customMessage' => $this->customMessage,
            ],
        );
    }
}
