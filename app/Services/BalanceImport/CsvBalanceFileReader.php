<?php

namespace App\Services\BalanceImport;

use InvalidArgumentException;

/**
 * Lit un fichier CSV de balance auxiliaire et le transforme en lignes brutes
 * prêtes pour {@see PennylaneBalanceRowParser} / {@see BalanceImportService}.
 *
 * Le mappage de colonnes se fait par index (pas par nom d'en-tête), car les
 * exports Pennylane répètent les en-têtes "Débiteur"/"Créditeur" pour
 * l'exercice courant et l'exercice N-1 (CLAUDE.md §10) : un mappage par nom
 * serait ambigu. Délimiteur par défaut ";" (la virgule est déjà le séparateur
 * décimal français).
 */
class CsvBalanceFileReader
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
     * @param  array<string, int>  $columnIndexMapping  ex. ['account_code' => 0, 'label' => 1, ...]
     * @return array<int, array{account_code: string, label: string, debit_current: string, credit_current: string, debit_previous: string, credit_previous: string}>
     */
    public static function read(
        string $path,
        array $columnIndexMapping,
        bool $hasHeaderRow = true,
        string $delimiter = ';',
    ): array {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("Fichier introuvable ou illisible : \"{$path}\"");
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new InvalidArgumentException("Impossible d'ouvrir le fichier : \"{$path}\"");
        }

        $rows = [];
        $isFirstLine = true;

        try {
            while (($columns = fgetcsv($handle, 0, $delimiter)) !== false) {
                if ($isFirstLine) {
                    $columns = self::stripBom($columns);
                    $isFirstLine = false;

                    if ($hasHeaderRow) {
                        continue;
                    }
                }

                if ($columns === [null] || $columns === false) {
                    continue;
                }

                $rows[] = self::mapColumns($columns, $columnIndexMapping);
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }

    /**
     * @param  array<int, string|null>  $columns
     * @param  array<string, int>  $columnIndexMapping
     * @return array{account_code: string, label: string, debit_current: string, credit_current: string, debit_previous: string, credit_previous: string}
     */
    private static function mapColumns(array $columns, array $columnIndexMapping): array
    {
        $row = [];

        foreach (self::EXPECTED_KEYS as $key) {
            $index = $columnIndexMapping[$key] ?? null;
            $row[$key] = $index !== null ? trim((string) ($columns[$index] ?? '')) : '';
        }

        return $row;
    }

    /**
     * @param  array<int, string|null>  $columns
     * @return array<int, string|null>
     */
    private static function stripBom(array $columns): array
    {
        if (isset($columns[0])) {
            $columns[0] = preg_replace('/^\x{FEFF}/u', '', $columns[0]);
        }

        return $columns;
    }
}
