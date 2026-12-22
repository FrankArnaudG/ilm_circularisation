<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Supplier extends Model
{
    /** @use HasFactory<\Database\Factories\SupplierFactory> */
    use HasFactory;

    protected $fillable = [
        'unified_name',
        'active',
        'siret',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(SupplierContact::class);
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(SupplierEntityAlias::class);
    }

    public function accountMappings(): HasMany
    {
        return $this->hasMany(AccountMapping::class);
    }

    /**
     * Pour chaque fournisseur de la collection donnée (avec accountMappings.entity
     * déjà chargé), les sociétés auxquelles il est rattaché : utilisé pour
     * déduire automatiquement entité/compte/libellé en saisie manuelle de balance
     * au lieu de les ressaisir (cf. ReferentialController, un compte auxiliaire
     * = un rattachement entité<->fournisseur).
     *
     * @param  Collection<int, self>  $suppliers
     * @return Collection<int, Collection<int, array{id: int, name: string}>>
     */
    public static function entityAttachmentOptionsMap(Collection $suppliers): Collection
    {
        return $suppliers->mapWithKeys(fn (self $supplier) => [
            $supplier->id => $supplier->accountMappings
                ->filter(fn (AccountMapping $mapping) => $mapping->entity !== null)
                ->map(fn (AccountMapping $mapping) => [
                    'id' => $mapping->entity_id,
                    'name' => $mapping->entity->name,
                ])
                ->unique('id')
                ->values(),
        ]);
    }
}
