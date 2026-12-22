<?php

namespace App\Services\BalanceImport;

use InvalidArgumentException;

/**
 * Parse les montants au format français (virgule décimale, pas de séparateur
 * de milliers — voir CLAUDE.md §10) en centimes entiers. Jamais de flottant :
 * voir CLAUDE.md §7 et §16.
 */
class FrenchAmountParser
{
    public static function parseToCents(string $raw): int
    {
        // Normalise les espaces (classiques et insécables) utilisés parfois
        // comme séparateur de milliers dans des relevés non-Pennylane.
        $normalized = str_replace(["\u{A0}", "\u{202F}", ' '], '', $raw);

        // La partie décimale est optionnelle : un montant rond (ex. "10000")
        // vaut 10000,00 (voir StoreManualBalanceLineRequest, déjà tolérant).
        if (! preg_match('/^(-?)(\d+)(?:,(\d{2}))?$/', $normalized, $matches)) {
            throw new InvalidArgumentException("Montant invalide : \"{$raw}\"");
        }

        [, $sign, $integerPart] = $matches;
        $decimalPart = $matches[3] ?? '00';

        $cents = ((int) $integerPart) * 100 + (int) $decimalPart;

        return $sign === '-' ? -$cents : $cents;
    }
}
