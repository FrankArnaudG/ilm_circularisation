<?php

namespace App\Services\Referential;

use App\Models\AccountMapping;
use App\Models\Entity;
use App\Models\Supplier;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Importe le référentiel fournisseurs (CLAUDE.md : entités + fournisseurs +
 * SIRET + contact principal) depuis le fichier Excel consolidé de
 * l'entreprise (« Liste Frs Email Circularisation.xlsx ») : une ligne = un
 * fournisseur connu pour une entité donnée, avec son SIRET, son compte
 * auxiliaire interne pour cette entité, et son contact e-mail.
 *
 * Un contact principal est obligatoire pour circulariser un fournisseur
 * (cf. ReferentialController::storeSupplier) : les lignes sans e-mail sont
 * ignorées plutôt que de créer un fournisseur invalide. Le compte auxiliaire
 * (colonne « Auxiliary account ») est enregistré comme AccountMapping
 * entité/compte -> fournisseur, pour que l'import de balance ultérieur le
 * rattache automatiquement (CLAUDE.md §5 étape 1).
 */
class SupplierReferentialImportService
{
    private const EXPECTED_HEADERS = [
        'entity' => 'société',
        'supplier_name' => 'supplier name',
        'siret' => 'supplier siret',
        'auxiliary_account' => 'auxiliary account',
        'contact_email' => 'contact email',
    ];

    public function import(string $path): SupplierReferentialImportResult
    {
        $sheet = IOFactory::load($path)->getActiveSheet();

        $columnIndex = [];
        $entitiesCreated = 0;
        $suppliersCreated = 0;
        $suppliersSkippedNoEmail = 0;
        $suppliersAlreadyExisting = 0;

        $entitiesByName = Entity::all()->keyBy(fn (Entity $entity) => mb_strtolower($entity->name));
        $suppliersByName = Supplier::all()->keyBy(fn (Supplier $supplier) => mb_strtolower(trim($supplier->unified_name)));
        $accountMappingsByKey = AccountMapping::all()
            ->keyBy(fn (AccountMapping $mapping) => $mapping->entity_id.'|'.mb_strtolower($mapping->account_code));

        $isFirstRow = true;

        foreach ($sheet->getRowIterator() as $sheetRow) {
            $columns = [];

            foreach ($sheetRow->getCellIterator() as $cell) {
                $columns[] = trim((string) ($cell->getValue() ?? ''));
            }

            if ($isFirstRow) {
                $columnIndex = $this->resolveColumnIndex($columns);
                $isFirstRow = false;

                continue;
            }

            if (implode('', $columns) === '') {
                continue;
            }

            $entityLabel = trim((string) ($columns[$columnIndex['entity']] ?? ''));
            $supplierName = trim((string) ($columns[$columnIndex['supplier_name']] ?? ''));
            $contactEmail = trim((string) ($columns[$columnIndex['contact_email']] ?? ''));
            $auxiliaryAccount = trim((string) ($columns[$columnIndex['auxiliary_account']] ?? ''));

            if ($supplierName === '') {
                continue;
            }

            $entityName = strtoupper(preg_replace('/\.xlsx$/i', '', $entityLabel));
            $entity = $entitiesByName->get(mb_strtolower($entityName));

            if ($entityName !== '' && $entity === null) {
                $entity = Entity::create([
                    'name' => $entityName,
                ]);

                $entitiesByName->put(mb_strtolower($entityName), $entity);
                $entitiesCreated++;
            }

            $supplierKey = mb_strtolower($supplierName);
            $supplier = $suppliersByName->get($supplierKey);

            if ($supplier === null) {
                if ($contactEmail === '' || ! filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
                    $suppliersSkippedNoEmail++;

                    continue;
                }

                $supplier = Supplier::create([
                    'unified_name' => $supplierName,
                    'active' => true,
                    'siret' => $this->nullIfBlank($columns[$columnIndex['siret']] ?? ''),
                ]);

                $supplier->contacts()->create([
                    'email' => $contactEmail,
                    'role' => 'primary',
                ]);

                $suppliersByName->put($supplierKey, $supplier);
                $suppliersCreated++;
            } else {
                $suppliersAlreadyExisting++;
            }

            if ($entity !== null && $auxiliaryAccount !== '') {
                $mappingKey = $entity->id.'|'.mb_strtolower($auxiliaryAccount);
                $existingMapping = $accountMappingsByKey->get($mappingKey);

                if ($existingMapping === null) {
                    $existingMapping = AccountMapping::create([
                        'entity_id' => $entity->id,
                        'account_code' => $auxiliaryAccount,
                        'supplier_id' => $supplier->id,
                    ]);

                    $accountMappingsByKey->put($mappingKey, $existingMapping);
                } elseif ($existingMapping->supplier_id !== $supplier->id) {
                    $existingMapping->update(['supplier_id' => $supplier->id]);
                }
            }
        }

        return new SupplierReferentialImportResult(
            entitiesCreated: $entitiesCreated,
            suppliersCreated: $suppliersCreated,
            suppliersSkippedNoEmail: $suppliersSkippedNoEmail,
            suppliersAlreadyExisting: $suppliersAlreadyExisting,
        );
    }

    private function nullIfBlank(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @param  array<int, string>  $headerColumns
     * @return array<string, int>
     */
    private function resolveColumnIndex(array $headerColumns): array
    {
        $normalized = array_map(fn (string $value) => mb_strtolower(trim($value)), $headerColumns);

        $columnIndex = [];

        foreach (self::EXPECTED_HEADERS as $key => $headerLabel) {
            $position = array_search($headerLabel, $normalized, true);

            if ($position === false) {
                throw new \InvalidArgumentException("Colonne attendue introuvable dans le fichier : \"{$headerLabel}\".");
            }

            $columnIndex[$key] = $position;
        }

        return $columnIndex;
    }
}
