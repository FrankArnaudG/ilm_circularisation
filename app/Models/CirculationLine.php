<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CirculationLine extends Model
{
    /** @use HasFactory<\Database\Factories\CirculationLineFactory> */
    use HasFactory;

    protected $table = 'circularization_lines';

    protected $fillable = [
        'request_id',
        'entity_id',
        'book_balance_snapshot',
        'declared_amount',
        'declared_direction',
        'normalized_balance',
        'gap',
        'status',
        'file_id',
        'comment',
        'internal_note',
        'qualification',
        'validated_by',
        'validated_at',
        'conversation_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'validated_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(CirculationRequest::class, 'request_id');
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CirculationLineMessage::class, 'line_id')->orderBy('created_at');
    }
}
