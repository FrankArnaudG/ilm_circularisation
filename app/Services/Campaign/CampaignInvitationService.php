<?php

namespace App\Services\Campaign;

use App\Mail\CirculationInvitationCcNoticeMail;
use App\Mail\CirculationInvitationMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Envoi des e-mails d'invitation à circularisation (CLAUDE.md §5, étape 3) :
 * un e-mail par demande, au contact principal du fournisseur, avec le lien
 * sécurisé à usage unique. Les destinataires en copie (e-mails secondaires
 * propres à CE fournisseur + équipe interne) ne reçoivent jamais ce lien :
 * ils reçoivent un e-mail totalement séparé, sans aucune trace du lien (ni
 * visible ni dans le code source) — voir CirculationInvitationCcNoticeMail.
 * Un fournisseur peut avoir plusieurs e-mails secondaires (CLAUDE.md) ; lors
 * d'un lancement groupé, chaque demande ne met en copie QUE les e-mails
 * secondaires de SON propre fournisseur (jamais ceux d'un autre fournisseur
 * du même lot) — la boucle ci-dessous recalcule `$supplier` à chaque
 * itération, ce qui garantit cette isolation. Les fournisseurs sans contact
 * principal sont signalés sans être envoyés (déjà repérés en
 * prévisualisation).
 */
class CampaignInvitationService
{
    /**
     * $toOverride : adresse « À » ponctuelle globale (ancien comportement,
     * encore utile pour un lancement à un seul fournisseur) — ignorée dès que
     * la campagne regroupe plusieurs demandes. Pour un lot, utiliser plutôt
     * l'adresse saisie ligne par ligne sur l'écran de prévisualisation
     * ($result->toOverridesByRequestId), qui prévaut toujours sur celle-ci :
     * chaque demande garde sa propre adresse, jamais une seule pour tout le
     * monde.
     *
     * $ccEmails : liste de Cc ponctuelle pour cet envoi (équipe interne par
     * défaut + éventuels ajouts), jamais sauvegardée comme liste par défaut
     * ici (voir Référentiel pour la liste par défaut elle-même) ; reçoit un
     * e-mail d'information séparé, sans le lien, pour chaque demande envoyée.
     *
     * $customSubject/$customMessage : édition ponctuelle saisie juste avant
     * l'envoi (décision produit) ; s'applique à tous les destinataires de cet
     * envoi, jamais sauvegardée comme modèle par défaut.
     *
     * @param  array<int, string>  $ccEmails
     * @return array<int, array{request: \App\Models\CirculationRequest, supplier: \App\Models\Supplier}>
     */
    public function sendForCampaign(
        CampaignCreationResult $result,
        ?string $customSubject = null,
        ?string $customMessage = null,
        ?string $toOverride = null,
        array $ccEmails = [],
    ): array {
        $skipped = [];
        $requests = $result->campaign->requests;
        $toOverride = count($requests) === 1 ? $toOverride : null;

        foreach ($requests as $request) {
            $supplier = $request->supplier;
            $primaryContact = $supplier->contacts->firstWhere('role', 'primary');
            $perRequestOverride = $result->toOverridesByRequestId[$request->id] ?? null;
            $primaryEmail = $perRequestOverride ?: $toOverride ?: $primaryContact?->email;

            if ($primaryEmail === null) {
                $skipped[] = ['request' => $request, 'supplier' => $supplier];

                continue;
            }

            $plainToken = $result->plainTokensByRequestId[$request->id] ?? null;

            if ($plainToken === null) {
                $skipped[] = ['request' => $request, 'supplier' => $supplier];

                continue;
            }

            $entityNames = $request->lines->pluck('entity.name')->all();

            Mail::to($primaryEmail)->send(new CirculationInvitationMail(
                supplierName: $supplier->unified_name,
                entityNames: $entityNames,
                portalUrl: URL::to('/portail/'.$plainToken),
                dueDate: $request->expires_at,
                customSubject: $customSubject,
                customMessage: $customMessage,
            ));

            $secondaryEmails = $supplier->contacts->where('role', 'secondary')->pluck('email');

            $noticeRecipients = collect($ccEmails)
                ->merge($secondaryEmails)
                ->filter()
                ->unique()
                ->reject(fn (string $email) => strcasecmp($email, $primaryEmail) === 0);

            foreach ($noticeRecipients as $ccEmail) {
                Mail::to($ccEmail)->send(new CirculationInvitationCcNoticeMail(
                    supplierName: $supplier->unified_name,
                    entityNames: $entityNames,
                    primaryEmail: $primaryEmail,
                    dueDate: $request->expires_at,
                    customSubject: $customSubject,
                    customMessage: $customMessage,
                ));
            }

            $request->update([
                'last_sent_at' => now(),
                'first_sent_at' => now(),
                'email_status' => 'sent',
            ]);

            $request->lines()->where('status', 'NON_ENVOYE')->update(['status' => 'ENVOYE']);
        }

        return $skipped;
    }
}
