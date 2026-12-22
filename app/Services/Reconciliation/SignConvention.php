<?php

namespace App\Services\Reconciliation;

use InvalidArgumentException;

/**
 * Convention de signe unique du projet (CLAUDE.md §7) :
 * dette envers le fournisseur = positif, créance sur le fournisseur = négatif.
 * Tous les montants sont en centimes entiers, jamais en flottant.
 */
class SignConvention
{
    public static function fromDebitCredit(int $debitCents, int $creditCents): int
    {
        return $creditCents - $debitCents;
    }

    public static function fromDeclaredDirection(string $direction, int $amountCents): int
    {
        return match ($direction) {
            'NOUS_DEVONS' => $amountCents,
            'IL_NOUS_DOIT' => -$amountCents,
            'NUL' => 0,
            default => throw new InvalidArgumentException("Sens de solde inconnu : \"{$direction}\""),
        };
    }

    public static function gap(int $bookBalanceCents, int $normalizedSupplierBalanceCents): int
    {
        return $bookBalanceCents - $normalizedSupplierBalanceCents;
    }

    public static function isWithinTolerance(int $gapCents, int $toleranceCents): bool
    {
        return abs($gapCents) <= $toleranceCents;
    }
}
