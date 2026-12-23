<?php

namespace App\Services\Campaign;

use App\Models\Campaign;

/**
 * Clôture de campagne (CLAUDE.md §5, étape 8) : verrouille la période une
 * fois que toutes les lignes sont pointées (réciproques) ou justifiées
 * (écart expliqué ou non expliqué), ou déjà validées. Une ligne encore en
 * attente d'envoi, de réponse, ou en écart non qualifié bloque la clôture.
 *
 * Il n'existe aucune action manuelle de clôture : elle se déclenche
 * automatiquement dès qu'une validation dans l'écran de rapprochement
 * (ReconciliationController::validateLine()) fait disparaître la dernière
 * ligne bloquante de la campagne.
 */
class CampaignClosureService
{
    private const BLOCKING_LINE_STATUSES = ['NON_ENVOYE', 'ENVOYE', 'OUVERT', 'ECART_A_JUSTIFIER'];

    /**
     * @return bool  true si la campagne vient d'être clôturée.
     */
    public function closeIfReady(Campaign $campaign): bool
    {
        if ($campaign->status !== 'open') {
            return false;
        }

        if ($this->pendingLineCount($campaign) > 0) {
            return false;
        }

        $campaign->update(['status' => 'closed']);

        return true;
    }

    public function pendingLineCount(Campaign $campaign): int
    {
        $campaign->loadMissing('requests.lines');

        return $campaign->requests
            ->flatMap(fn ($request) => $request->lines)
            ->filter(fn ($line) => in_array($line->status, self::BLOCKING_LINE_STATUSES, true))
            ->count();
    }
}
