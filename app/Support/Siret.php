<?php

namespace App\Support;

/**
 * Format (14 chiffres) et clé de contrôle (algorithme de Luhn) d'un numéro
 * SIRET, vérifiés localement sans appel externe. Exception documentée : les
 * SIRET de La Poste (SIREN 356000000) ne respectent historiquement pas
 * Luhn à cause d'un bug jamais corrigé dans leur numérotation interne — ils
 * sont donc acceptés sans vérifier la clé.
 */
class Siret
{
    private const LA_POSTE_SIREN = '356000000';

    public static function isValidFormat(string $siret): bool
    {
        return (bool) preg_match('/^\d{14}$/', $siret);
    }

    public static function isValidChecksum(string $siret): bool
    {
        if (! self::isValidFormat($siret)) {
            return false;
        }

        if (str_starts_with($siret, self::LA_POSTE_SIREN)) {
            return true;
        }

        $sum = 0;

        foreach (str_split(strrev($siret)) as $index => $digit) {
            $digit = (int) $digit;

            if ($index % 2 === 1) {
                $digit *= 2;

                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
        }

        return $sum % 10 === 0;
    }
}
