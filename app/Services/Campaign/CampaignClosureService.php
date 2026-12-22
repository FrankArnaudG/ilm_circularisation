<?php

namespace App\Services\Campaign;

use App\Models\Campaign;
use Illuminate\Validation\ValidationException;

/**
 * Clôture de campagne (CLAUDE.md §5, étape 8) : verrouille la période une
 * fois que toutes les lignes sont pointées (réciproques) ou justifiées
 * (écart expliqué ou non expliqué), ou déjà validées. Une ligne encore en
 * attente d'envoi, de réponse, ou en écart non qualifié bloque la clôture.
 */
class CampaignClosureService
{
    private const BLOCKING_LINE_STATUSES = ['NON_ENVOYE', 'ENVOYE', 'OUVERT', 'ECART_A_JUSTIFIER'];

    public function close(Campaign $campaign): void
    {
        if ($campaign->status !== 'open') {
            throw ValidationException::withMessages([
                'status' => 'Seule une campagne ouverte peut être clôturée.',
            ]);
        }

        if ($this->pendingLineCount($campaign) > 0) {
            throw ValidationException::withMessages([
                'status' => 'Toutes les lignes doivent être pointées ou justifiées avant de clôturer la campagne.',
            ]);
        }

        $campaign->update(['status' => 'closed']);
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
