<?php

namespace App\Services\BalanceImport;

/**
 * Décide si une ligne de balance Pennylane est un vrai compte fournisseur à
 * circulariser, ou une ligne à ignorer (sous-total de section, total général,
 * solde non significatif) — voir CLAUDE.md §5 (étape 1) et §10.
 */
class PennylaneRowClassifier
{
    public static function isTotalOrSubtotalLine(string $accountCode, string $label): bool
    {
        $normalizedLabel = self::stripAccents(mb_strtoupper(trim($label)));

        if (str_contains($normalizedLabel, 'TOTAL')) {
            return true;
        }

        // Un vrai compte fournisseur commence par "401" suivi d'autres caractères
        // (numériques ou alphabétiques, cf. doublons type "401CHRONOPO").
        return ! preg_match('/^401./', trim($accountCode));
    }

    public static function isSignificant(
        int $balanceCents,
        int $thresholdCents,
        bool $hasMovements = false,
        bool $includeZeroWithMovements = false,
    ): bool {
        if ($balanceCents === 0) {
            return $hasMovements && $includeZeroWithMovements;
        }

        return abs($balanceCents) >= $thresholdCents;
    }

    private static function stripAccents(string $value): string
    {
        $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

        return $transliterated !== false ? $transliterated : $value;
    }
}
