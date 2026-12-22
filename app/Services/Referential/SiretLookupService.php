<?php

namespace App\Services\Referential;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Vérifie l'existence réelle d'un SIRET auprès de l'API publique
 * « Recherche d'entreprises » (recherche-entreprises.api.gouv.fr, service
 * de l'État, gratuit, sans clé). Purement indicatif, jamais bloquant pour
 * la saisie : cette API exclut les établissements à diffusion non publique
 * et peut être temporairement indisponible ou en panne, ce qui ne doit
 * jamais empêcher d'enregistrer un fournisseur.
 */
class SiretLookupService
{
    /**
     * @return array{checked: bool, exists: ?bool, company_name: ?string}
     */
    public function lookup(string $siret): array
    {
        try {
            $response = Http::timeout(4)->get('https://recherche-entreprises.api.gouv.fr/search', [
                'q' => $siret,
                'per_page' => 1,
            ]);
        } catch (Throwable) {
            return ['checked' => false, 'exists' => null, 'company_name' => null];
        }

        if (! $response->successful()) {
            return ['checked' => false, 'exists' => null, 'company_name' => null];
        }

        foreach ($response->json('results') ?? [] as $result) {
            $etablissements = array_filter([
                ...($result['matching_etablissements'] ?? []),
                $result['siege'] ?? null,
            ]);

            foreach ($etablissements as $etablissement) {
                if (($etablissement['siret'] ?? null) === $siret) {
                    return [
                        'checked' => true,
                        'exists' => true,
                        'company_name' => $result['nom_complet'] ?? $result['nom_raison_sociale'] ?? null,
                    ];
                }
            }
        }

        return ['checked' => true, 'exists' => false, 'company_name' => null];
    }
}
