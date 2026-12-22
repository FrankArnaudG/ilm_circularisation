<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Journal d'audit (CLAUDE.md §11/§13 — non négociable) : toute action
 * mutante significative doit être tracée (qui, quoi, sur quel objet, avant
 * et après). user_id est nul pour les actions anonymes du portail public
 * fournisseur (pas de compte utilisateur côté fournisseur).
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(?int $userId, string $action, Model $object, ?array $before = null, ?array $after = null): void
    {
        AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'object_type' => $object::class,
            'object_id' => $object->getKey(),
            'before' => $before,
            'after' => $after,
            'at' => now(),
        ]);
    }
}
