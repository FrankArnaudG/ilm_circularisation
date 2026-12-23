<?php

namespace App\Services\BalanceImport;

use App\Models\AccountMapping;
use App\Models\Entity;
use App\Models\Supplier;

/**
 * Construit l'aperçu de l'import multi-fournisseurs (une ligne de balance =
 * un fournisseur), avec rapprochement par SIRET en priorité, puis par
 * AccountMapping existant (entité + code compte) si la ligne n'a pas de
 * SIRET ou qu'il ne correspond à aucun fournisseur connu. Rien n'est
 * persisté ici — c'est un pur calcul pour l'écran d'aperçu bloquant (voir
 * BalanceImportController::previewMultiSupplierFile/confirmMultiSupplierFile).
 *
 * @param  array<int, array{account_code: string, label: string, debit_current: string, credit_current: string, debit_previous: string, credit_previous: string, siret: string}>  $rawRows
 * @return array<int, array{account_code: string, label: string, debit_current: string, credit_current: string, debit_previous: string, credit_previous: string, siret: string, signed_balance_cents: int, resolved_supplier_id: ?int, resolved_supplier_name: ?string}>
 */
class MultiSupplierImportPreview
{
    public static function buildRows(Entity $entity, array $rawRows): array
    {
        $rows = [];

        foreach ($rawRows as $rawRow) {
            if (PennylaneRowClassifier::isTotalOrSubtotalLine($rawRow['account_code'], $rawRow['label'])) {
                continue;
            }

            $parsed = PennylaneBalanceRowParser::parse($rawRow);
            $siret = trim($rawRow['siret'] ?? '');

            $supplier = $siret !== ''
                ? Supplier::where('siret', $siret)->first()
                : null;

            if ($supplier === null) {
                $supplierId = AccountMapping::where([
                    'entity_id' => $entity->id,
                    'account_code' => $parsed->accountCode,
                ])->value('supplier_id');

                $supplier = $supplierId !== null ? Supplier::find($supplierId) : null;
            }

            // Les champs bruts (debit/credit) sont conservés tels quels : ce
            // sont eux que confirmMultiSupplierFile() repassera à
            // BalanceImportService::import(), qui les re-parse lui-même —
            // jamais signed_balance_cents, qui n'existe que pour l'affichage
            // de cet aperçu.
            $rows[] = [
                'account_code' => $parsed->accountCode,
                'label' => $parsed->label,
                'debit_current' => $rawRow['debit_current'],
                'credit_current' => $rawRow['credit_current'],
                'debit_previous' => $rawRow['debit_previous'],
                'credit_previous' => $rawRow['credit_previous'],
                'siret' => $siret,
                'signed_balance_cents' => $parsed->signedBalanceCents,
                'resolved_supplier_id' => $supplier?->id,
                'resolved_supplier_name' => $supplier?->unified_name,
            ];
        }

        return $rows;
    }
}
