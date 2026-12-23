<?php

namespace App\Services\BalanceImport;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Détecte l'index d'une colonne par son nom d'en-tête, sans lire tout le
 * fichier : utilisé uniquement pour repérer une colonne optionnelle (SIRET)
 * dont la position peut varier, contrairement aux 6 colonnes connues
 * (Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1) qui restent
 * mappées par position fixe (voir CsvBalanceFileReader/ExcelBalanceFileReader).
 */
class BalanceFileHeaderInspector
{
    public static function findColumnIndex(string $path, string $extension, string $headerName): ?int
    {
        $header = in_array($extension, ['xlsx', 'xls'], true)
            ? self::readExcelHeaderRow($path)
            : self::readCsvHeaderRow($path);

        foreach ($header as $index => $cell) {
            if (mb_strtolower(trim((string) $cell)) === mb_strtolower($headerName)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private static function readCsvHeaderRow(string $path, string $delimiter = ';'): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("Fichier introuvable ou illisible : \"{$path}\"");
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new InvalidArgumentException("Impossible d'ouvrir le fichier : \"{$path}\"");
        }

        try {
            $header = fgetcsv($handle, 0, $delimiter);

            return $header === false ? [] : array_map(fn ($cell) => trim((string) $cell), $header);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array<int, string>
     */
    private static function readExcelHeaderRow(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("Fichier introuvable ou illisible : \"{$path}\"");
        }

        $sheet = IOFactory::load($path)->getActiveSheet();

        foreach ($sheet->getRowIterator() as $row) {
            $header = [];

            foreach ($row->getCellIterator() as $cell) {
                $header[] = trim((string) ($cell->getValue() ?? ''));
            }

            return $header;
        }

        return [];
    }
}
