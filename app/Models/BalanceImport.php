<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BalanceImport extends Model
{
    /** @use HasFactory<\Database\Factories\BalanceImportFactory> */
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'period',
        'period_start',
        'period_end',
        'filename',
        'imported_by',
        'imported_at',
        'column_mapping',
    ];

    protected function casts(): array
    {
        return [
            'imported_at' => 'datetime',
            'period_start' => 'date',
            'period_end' => 'date',
            'column_mapping' => 'array',
        ];
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function importedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BalanceLine::class, 'import_id');
    }
}
