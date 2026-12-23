<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un message du ticket de conversation ouvert sur un écart (CirculationLine)
 * pour échanger librement avec le fournisseur par mail, en plus (et jamais
 * à la place) des actions Expliquer/Non expliqué. Peut porter plusieurs
 * pièces jointes (voir CirculationLineMessageAttachment).
 */
class CirculationLineMessage extends Model
{
    /** @use HasFactory<\Database\Factories\CirculationLineMessageFactory> */
    use HasFactory;

    protected $table = 'circularization_line_messages';

    protected $fillable = [
        'line_id',
        'sender',
        'author_user_id',
        'body',
    ];

    public function line(): BelongsTo
    {
        return $this->belongsTo(CirculationLine::class, 'line_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CirculationLineMessageAttachment::class, 'message_id');
    }
}
