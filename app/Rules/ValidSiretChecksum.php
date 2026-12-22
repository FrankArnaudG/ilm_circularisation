<?php

namespace App\Rules;

use App\Support\Siret;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validation serveur (jamais contournable depuis le client) du format et
 * de la clé de contrôle d'un SIRET, voir App\Support\Siret. Purement locale :
 * ne vérifie pas que ce SIRET existe réellement, voir SiretLookupService
 * pour la vérification auprès de l'INSEE (indicative, non bloquante).
 */
class ValidSiretChecksum implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $siret = (string) $value;

        if (! Siret::isValidFormat($siret)) {
            $fail('Le SIRET doit comporter exactement 14 chiffres.');

            return;
        }

        if (! Siret::isValidChecksum($siret)) {
            $fail('La clé de contrôle de ce SIRET est invalide (numéro probablement erroné).');
        }
    }
}
