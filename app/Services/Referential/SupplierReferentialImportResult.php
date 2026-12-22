<?php

namespace App\Services\Referential;

final readonly class SupplierReferentialImportResult
{
    public function __construct(
        public int $entitiesCreated,
        public int $suppliersCreated,
        public int $suppliersSkippedNoEmail,
        public int $suppliersAlreadyExisting,
    ) {
    }
}
