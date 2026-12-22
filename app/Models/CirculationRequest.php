<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CirculationRequest extends Model
{
    /** @use HasFactory<\Database\Factories\CirculationRequestFactory> */
    use HasFactory;

    protected $table = 'requests';

    protected $fillable = [
        'campaign_id',
        'supplier_id',
        'period',
        'token_hash',
        'expires_at',
        'last_sent_at',
        'first_sent_at',
        'email_status',
        'reminder_count',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'first_sent_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CirculationLine::class, 'request_id');
    }
}
