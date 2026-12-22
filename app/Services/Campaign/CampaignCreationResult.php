<?php

namespace App\Services\Campaign;

use App\Models\Campaign;

final readonly class CampaignCreationResult
{
    /**
     * @param  array<int, string>  $plainTokensByRequestId  id de la demande => token en clair (jamais stocké)
     * @param  array<int, string>  $toOverridesByRequestId  id de la demande => adresse « À » ponctuelle saisie ligne
     *                                                        par ligne à la prévisualisation (jamais persistée)
     */
    public function __construct(
        public Campaign $campaign,
        public array $plainTokensByRequestId,
        public array $toOverridesByRequestId = [],
    ) {
    }
}
