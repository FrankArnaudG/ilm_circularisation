<?php

namespace App\Support;

/**
 * Formatage d'affichage uniquement — les montants restent des centimes
 * entiers partout ailleurs dans l'application (CLAUDE.md §7/§16).
 */
class Money
{
    public static function formatEuros(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absoluteCents = abs($cents);

        $euros = intdiv($absoluteCents, 100);
        $centimes = $absoluteCents % 100;

        $formattedEuros = number_format($euros, 0, '', ' ');
        $formattedCentimes = str_pad((string) $centimes, 2, '0', STR_PAD_LEFT);

        return "{$sign}{$formattedEuros},{$formattedCentimes} €";
    }
}
