<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une pièce jointe d'un message de conversation (CirculationLineMessage) :
 * plusieurs pièces possibles par message.
 */
class CirculationLineMessageAttachment extends Model
{
    /** @use HasFactory<\Database\Factories\CirculationLineMessageAttachmentFactory> */
    use HasFactory;

    protected $table = 'circularization_line_message_attachments';

    protected $fillable = [
        'message_id',
        'file_id',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(CirculationLineMessage::class, 'message_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }
}
