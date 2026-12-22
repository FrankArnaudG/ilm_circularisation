<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BalanceLine extends Model
{
    /** @use HasFactory<\Database\Factories\BalanceLineFactory> */
    use HasFactory;

    protected $fillable = [
        'import_id',
        'account_code',
        'label',
        'signed_balance',
        'prev_signed_balance',
        'supplier_id',
    ];

    public function import(): BelongsTo
    {
        return $this->belongsTo(BalanceImport::class, 'import_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
