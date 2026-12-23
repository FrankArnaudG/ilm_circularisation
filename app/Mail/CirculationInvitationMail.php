<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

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
            subject: $this->subjectWithEntity(),
        );
    }

    /**
     * L'objet saisi sur l'écran de prévisualisation est unique pour tout le
     * lot envoyé (CampaignInvitationService::sendForCampaign), alors que
     * l'entité varie demande par demande : on insère donc le nom de
     * l'entité entre parenthèses ici, juste après « Circularisation des
     * comptes fournisseurs », pour que chaque destinataire voie la bonne
     * entité sans dépendre de ce que l'utilisateur a tapé.
     */
    private function subjectWithEntity(): string
    {
        $subject = $this->customSubject ?: 'Confirmation de solde fournisseur';
        $entityLabel = implode(', ', array_unique($this->entityNames));

        if ($entityLabel === '') {
            return $subject;
        }

        $marker = 'Circularisation des comptes fournisseurs';

        return str_contains($subject, $marker)
            ? Str::replaceFirst($marker, "{$marker} ({$entityLabel})", $subject)
            : "{$subject} ({$entityLabel})";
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
