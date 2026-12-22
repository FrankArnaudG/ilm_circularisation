<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Journal d'audit immuable (CLAUDE.md §11/§13) : chaque entrée trace qui a
 * fait quoi, sur quel objet, avec l'état avant/après. Pas de updated_at :
 * une entrée n'est jamais modifiée après coup.
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'audit_log';

    protected $fillable = [
        'user_id',
        'action',
        'object_type',
        'object_id',
        'before',
        'after',
        'at',
    ];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
