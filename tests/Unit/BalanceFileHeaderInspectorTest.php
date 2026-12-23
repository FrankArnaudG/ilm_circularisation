<?php

use App\Services\BalanceImport\BalanceFileHeaderInspector;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function writeHeaderCsv(string $header): string
{
    $path = tempnam(sys_get_temp_dir(), 'header_csv_');
    file_put_contents($path, $header."\n401MCI000000;MCI;0,00;152536,95;0,00;0,00\n");

    return $path;
}

it('détecte l\'index de la colonne SIRET dans un en-tête CSV', function () {
    $path = writeHeaderCsv('Compte;Libellé;SIRET;Débiteur;Créditeur');

    expect(BalanceFileHeaderInspector::findColumnIndex($path, 'csv', 'SIRET'))->toBe(2);

    unlink($path);
});

it('retourne null si la colonne SIRET est absente d\'un en-tête CSV', function () {
    $path = writeHeaderCsv('Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1');

    expect(BalanceFileHeaderInspector::findColumnIndex($path, 'csv', 'SIRET'))->toBeNull();

    unlink($path);
});

it('détecte l\'index de la colonne SIRET dans un en-tête Excel, insensible à la casse', function () {
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray(['Compte', 'Libellé', 'Débiteur', 'siret'], null, 'A1');
    $path = tempnam(sys_get_temp_dir(), 'header_xlsx_').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    expect(BalanceFileHeaderInspector::findColumnIndex($path, 'xlsx', 'SIRET'))->toBe(3);

    unlink($path);
});
