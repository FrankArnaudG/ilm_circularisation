<?php

namespace App\Services\BalanceImport;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Lit un fichier Excel (.xlsx) de balance auxiliaire et le transforme en
 * lignes brutes dans le même format que {@see CsvBalanceFileReader}, pour
 * rester compatible avec {@see PennylaneBalanceRowParser} / BalanceImportService
 * (CLAUDE.md §5 étape 1 : « Dépôt d'un fichier CSV/Excel »).
 *
 * Les montants sont toujours renvoyés au format décimal français
 * (virgule, sans séparateur de milliers), que la cellule Excel soit un
 * nombre ou un texte, car FrenchAmountParser n'accepte que ce format.
 */
class ExcelBalanceFileReader
{
    private const EXPECTED_KEYS = [
        'account_code',
        'label',
        'debit_current',
        'credit_current',
        'debit_previous',
        'credit_previous',
        // Colonne optionnelle, absente du mapping par défaut (retombe sur ''
        // comme les autres clés non mappées) : seul l'import multi-fournisseurs
        // (BalanceFileHeaderInspector) la renseigne, détectée par en-tête.
        'siret',
    ];

    /**
     * @param  array<string, int>  $columnIndexMapping
     * @return array<int, array{account_code: string, label: string, debit_current: string, credit_current: string, debit_previous: string, credit_previous: string}>
     */
    public static function read(string $path, array $columnIndexMapping, bool $hasHeaderRow = true): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("Fichier introuvable ou illisible : \"{$path}\"");
        }

        $sheet = IOFactory::load($path)->getActiveSheet();

        $rows = [];
        $isFirstRow = true;

        foreach ($sheet->getRowIterator() as $sheetRow) {
            $columns = [];

            foreach ($sheetRow->getCellIterator() as $cell) {
                $columns[] = self::cellToString($cell->getValue());
            }

            if ($isFirstRow) {
                $isFirstRow = false;

                if ($hasHeaderRow) {
                    continue;
                }
            }

            if (self::isBlankRow($columns)) {
                continue;
            }

            $rows[] = self::mapColumns($columns, $columnIndexMapping);
        }

        return $rows;
    }

    private static function cellToString(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            return number_format($value, 2, ',', '');
        }

        return trim((string) ($value ?? ''));
    }

    /**
     * @param  array<int, string>  $columns
     */
    private static function isBlankRow(array $columns): bool
    {
        return implode('', $columns) === '';
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<string, int>  $columnIndexMapping
     * @return array{account_code: string, label: string, debit_current: string, credit_current: string, debit_previous: string, credit_previous: string}
     */
    private static function mapColumns(array $columns, array $columnIndexMapping): array
    {
        $row = [];

        foreach (self::EXPECTED_KEYS as $key) {
            $index = $columnIndexMapping[$key] ?? null;
            $row[$key] = $index !== null ? ($columns[$index] ?? '') : '';
        }

        return $row;
    }
}
