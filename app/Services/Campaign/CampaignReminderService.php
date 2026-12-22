<?php

namespace App\Services\Campaign;

use App\Mail\CirculationInvitationCcNoticeMail;
use App\Mail\CirculationReminderMail;
use App\Models\CirculationRequest;
use App\Models\DefaultCcEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Relance manuelle (bouton « Relancer » sur une demande) : au contact
 * principal, tant que le fournisseur n'a pas encore envoyé sa déclaration
 * (au moins une ligne encore en attente). Peut être envoyée autant de fois
 * que souhaité jusque-là, et chaque relance est tracée (date) pour
 * affichage d'un historique. Chaque relance régénère un nouveau token
 * (l'ancien lien cesse de fonctionner), car le token en clair n'est jamais
 * conservé (CLAUDE.md §13). Les destinataires en Cc (équipe interne) ne
 * reçoivent jamais ce lien : un e-mail d'information séparé leur est
 * envoyé, voir CirculationInvitationCcNoticeMail.
 */
class CampaignReminderService
{
    private const PENDING_LINE_STATUSES = ['NON_ENVOYE', 'ENVOYE', 'OUVERT'];

    /**
     * @param  string  $toEmail  Destinataire réel, toujours modifiable sur la page de prévisualisation.
     * @param  ?string  $customSubject  Objet personnalisé pour cet envoi uniquement (jamais persisté comme modèle).
     * @param  ?string  $customMessage  Message personnalisé pour cet envoi uniquement (jamais persisté comme modèle).
     * @param  array<int, string>  $ccEmails  Équipe interne à notifier (sans le lien), ponctuel pour cet envoi.
     */
    public function remindNow(CirculationRequest $request, string $toEmail, ?string $customSubject = null, ?string $customMessage = null, array $ccEmails = []): void
    {
        if (! $this->hasPendingLines($request)) {
            throw ValidationException::withMessages([
                'status' => 'Cette demande n\'a plus aucune ligne en attente de déclaration.',
            ]);
        }

        $this->send($request, toEmail: $toEmail, customSubject: $customSubject, customMessage: $customMessage, ccEmails: $ccEmails);
    }

    /**
     * Ce que verrait réellement le fournisseur si on relance maintenant,
     * voir CampaignController::remind().
     *
     * @return array{primary_email: ?string, subject_simple: string, message_simple: string,
     *               default_cc_emails: array<int, string>}
     */
    public function previewReminder(CirculationRequest $request): array
    {
        if (! $this->hasPendingLines($request)) {
            throw ValidationException::withMessages([
                'status' => 'Cette demande n\'a plus aucune ligne en attente de déclaration.',
            ]);
        }

        $supplier = $request->supplier;

        // Équipe interne mise en copie par défaut (Référentiel uniquement) :
        // simple suggestion éditable.
        $defaultCcEmails = DefaultCcEmail::pluck('email')->unique()->values()->all();

        return [
            'primary_email' => $supplier->contacts->firstWhere('role', 'primary')?->email,
            'subject_simple' => $this->defaultSubject($request),
            'message_simple' => $this->defaultMessage($request),
            'default_cc_emails' => $defaultCcEmails,
        ];
    }

    private function defaultSubject(CirculationRequest $request): string
    {
        $entityName = $request->lines->first()?->entity?->name;

        return "Relance - Circularisation des comptes fournisseurs ({$entityName})";
    }

    private function defaultMessage(CirculationRequest $request): string
    {
        $entityName = $request->lines->first()?->entity?->name;

        return "Sauf erreur de notre part, nous n'avons pas encore reçu votre déclaration de solde concernant notre entité {$entityName} au titre de notre clôture comptable.\n\nMerci de bien vouloir nous transmettre votre solde ainsi que votre relevé de compte dans les meilleurs délais, via ce lien sécurisé :";
    }

    private function hasPendingLines(CirculationRequest $request): bool
    {
        return $request->lines->contains(fn ($line) => in_array($line->status, self::PENDING_LINE_STATUSES, true));
    }

    private function send(CirculationRequest $request, string $toEmail, ?string $customSubject = null, ?string $customMessage = null, array $ccEmails = []): void
    {
        $supplier = $request->supplier;
        $entityNames = $request->lines->pluck('entity.name')->all();

        $token = TokenGenerator::generate();
        $request->update(['token_hash' => $token->hash]);

        Mail::to($toEmail)->send(new CirculationReminderMail(
            supplierName: $supplier->unified_name,
            entityNames: $entityNames,
            portalUrl: URL::to('/portail/'.$token->plain),
            customSubject: $customSubject,
            customMessage: $customMessage,
        ));

        $noticeRecipients = collect($ccEmails)
            ->filter()
            ->unique()
            ->reject(fn (string $email) => strcasecmp($email, $toEmail) === 0);

        foreach ($noticeRecipients as $ccEmail) {
            Mail::to($ccEmail)->send(new CirculationInvitationCcNoticeMail(
                supplierName: $supplier->unified_name,
                entityNames: $entityNames,
                primaryEmail: $toEmail,
                dueDate: $request->expires_at,
                customSubject: $customSubject,
                customMessage: $customMessage,
            ));
        }

        $request->update([
            'last_sent_at' => now(),
            'email_status' => 'relance',
            'reminder_count' => $request->reminder_count + 1,
        ]);
    }
}
