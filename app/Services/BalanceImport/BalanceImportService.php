<?php

namespace App\Services\BalanceImport;

use App\Models\AccountMapping;
use App\Models\BalanceImport;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Orchestration de l'import d'une balance auxiliaire fournisseurs (CLAUDE.md
 * §5, étape 1) : exclusion des lignes de total/sous-total, conversion en
 * solde signé, rattachement au référentiel (ou file "à affecter").
 */
class BalanceImportService
{
    /**
     * @param  array<int, array{account_code: string, label: string, debit_current: string, credit_current: string, debit_previous: string, credit_previous: string}>  $rows
     * @param  array<string, int>  $supplierIdOverrides  Rapprochement déjà résolu (SIRET ou choix manuel sur l'écran
     *                                                     d'aperçu multi-fournisseurs), indexé par account_code : force
     *                                                     la mise à jour de l'AccountMapping plutôt que le firstOrCreate
     *                                                     par défaut, pour que les imports futurs en bénéficient aussi.
     */
    public function import(Entity $entity, string $period, User $user, string $filename, array $rows, ?string $periodStart = null, ?string $periodEnd = null, bool $applyPennylaneClassifier = true, array $supplierIdOverrides = []): BalanceImport
    {
        return DB::transaction(function () use ($entity, $period, $periodStart, $periodEnd, $user, $filename, $rows, $applyPennylaneClassifier, $supplierIdOverrides) {
            $import = BalanceImport::create([
                'entity_id' => $entity->id,
                'period' => $period,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'filename' => $filename,
                'imported_by' => $user->id,
                'imported_at' => now(),
            ]);

            foreach ($rows as $row) {
                // Le filtre total/sous-total Pennylane ne s'applique qu'aux
                // fichiers importés : une saisie manuelle n'a qu'une ligne,
                // volontaire, dont le compte peut être un code non-401
                // auto-généré (rattachement fournisseur/société).
                if ($applyPennylaneClassifier && PennylaneRowClassifier::isTotalOrSubtotalLine($row['account_code'], $row['label'])) {
                    continue;
                }

                $parsed = PennylaneBalanceRowParser::parse($row);

                // Un code de compte vide doit être traité comme l'absence de
                // code (null), pas comme la chaîne vide : les rattachements
                // faits depuis le Référentiel (sans compte auxiliaire réel,
                // voir ReferentialController::attachEntities) stockent null,
                // et '' ne matcherait jamais null en base, créant à tort un
                // nouveau mapping non résolu (supplier_id null) à chaque
                // import au lieu de retrouver le bon fournisseur.
                $accountCodeKey = $parsed->accountCode !== '' ? $parsed->accountCode : null;
                $override = $accountCodeKey !== null ? ($supplierIdOverrides[$accountCodeKey] ?? null) : null;

                $mapping = $override !== null
                    ? AccountMapping::updateOrCreate(
                        ['entity_id' => $entity->id, 'account_code' => $accountCodeKey],
                        ['account_label' => $parsed->label, 'supplier_id' => $override],
                    )
                    : AccountMapping::firstOrCreate(
                        ['entity_id' => $entity->id, 'account_code' => $accountCodeKey],
                        ['account_label' => $parsed->label, 'supplier_id' => null],
                    );

                $import->lines()->create([
                    'account_code' => $parsed->accountCode,
                    'label' => $parsed->label,
                    'signed_balance' => $parsed->signedBalanceCents,
                    'prev_signed_balance' => $parsed->previousSignedBalanceCents,
                    'supplier_id' => $mapping->supplier_id,
                ]);
            }

            return $import->load('lines');
        });
    }
}
