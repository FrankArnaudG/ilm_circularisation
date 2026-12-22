<?php

namespace App\Services\Campaign;

/**
 * Génère les tokens d'accès fournisseur. Le token en clair n'est jamais
 * stocké : seul son hash est persisté (CLAUDE.md §13).
 */
class TokenGenerator
{
    public static function generate(): GeneratedToken
    {
        // 32 octets minimum (CLAUDE.md §13).
        $plain = bin2hex(random_bytes(32));

        return new GeneratedToken(
            plain: $plain,
            hash: hash('sha256', $plain),
        );
    }

    public static function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}
