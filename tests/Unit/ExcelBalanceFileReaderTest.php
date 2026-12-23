<?php

use App\Services\BalanceImport\ExcelBalanceFileReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function writeTempXlsx(array $rows): string
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();

    foreach ($rows as $rowIndex => $row) {
        // strictNullComparison: true, car la comparaison par défaut de fromArray()
        // est non stricte et traite 0 == null, ce qui effacerait les cellules à 0.
        $sheet->fromArray($row, null, 'A'.($rowIndex + 1), true);
    }

    $path = tempnam(sys_get_temp_dir(), 'balance_xlsx_').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    return $path;
}

$mapping = [
    'account_code' => 0,
    'label' => 1,
    'debit_current' => 2,
    'credit_current' => 3,
    'debit_previous' => 4,
    'credit_previous' => 5,
];

it('lit un classeur Excel et saute la ligne d\'en-tête', function () use ($mapping) {
    $path = writeTempXlsx([
        ['Compte', 'Libellé', 'Débiteur', 'Créditeur', 'Débiteur N-1', 'Créditeur N-1'],
        ['401MCI000000', 'MCI', 0, 152536.95, 0, 0],
    ]);

    $rows = ExcelBalanceFileReader::read($path, $mapping);

    expect($rows)->toHaveCount(1)
        ->and($rows[0])->toBe([
            'account_code' => '401MCI000000',
            'label' => 'MCI',
            'debit_current' => '0,00',
            'credit_current' => '152536,95',
            'debit_previous' => '0,00',
            'credit_previous' => '0,00',
            'siret' => '',
        ]);

    unlink($path);
});

it('ignore les lignes entièrement vides', function () use ($mapping) {
    $path = writeTempXlsx([
        ['Compte', 'Libellé', 'Débiteur', 'Créditeur', 'Débiteur N-1', 'Créditeur N-1'],
        ['401MCI000000', 'MCI', 0, 152536.95, 0, 0],
        [null, null, null, null, null, null],
    ]);

    $rows = ExcelBalanceFileReader::read($path, $mapping);

    expect($rows)->toHaveCount(1);

    unlink($path);
});

it('ignore la ligne d\'en-tête seulement si hasHeaderRow est vrai', function () use ($mapping) {
    $path = writeTempXlsx([
        ['401MCI000000', 'MCI', 0, 152536.95, 0, 0],
    ]);

    $rows = ExcelBalanceFileReader::read($path, $mapping, hasHeaderRow: false);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['account_code'])->toBe('401MCI000000');

    unlink($path);
});

it('refuse un fichier introuvable', function () use ($mapping) {
    expect(fn () => ExcelBalanceFileReader::read('/chemin/inexistant.xlsx', $mapping))
        ->toThrow(InvalidArgumentException::class);
});
