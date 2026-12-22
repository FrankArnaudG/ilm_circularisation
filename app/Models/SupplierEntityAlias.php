<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierEntityAlias extends Model
{
    /** @use HasFactory<\Database\Factories\SupplierEntityAliasFactory> */
    use HasFactory;

    protected $fillable = [
        'supplier_id',
        'entity_id',
        'name_at_supplier',
        'customer_account_at_supplier',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }
}
