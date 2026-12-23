<?php

use App\Services\BalanceImport\CsvBalanceFileReader;

function writeTempCsv(string $content): string
{
    $path = tempnam(sys_get_temp_dir(), 'balance_csv_');
    file_put_contents($path, $content);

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

it('lit un CSV avec délimiteur point-virgule et saute l\'en-tête', function () use ($mapping) {
    $path = writeTempCsv(
        "Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1\n" .
        "401MCI000000;MCI;0,00;152536,95;0,00;0,00\n"
    );

    $rows = CsvBalanceFileReader::read($path, $mapping);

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

it('retire le BOM UTF-8 en tête de fichier', function () use ($mapping) {
    $path = writeTempCsv(
        "\u{FEFF}Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1\n" .
        "401MCI000000;MCI;0,00;152536,95;0,00;0,00\n"
    );

    $rows = CsvBalanceFileReader::read($path, $mapping);

    expect($rows[0]['account_code'])->toBe('401MCI000000');

    unlink($path);
});

it('lit plusieurs lignes, y compris les totaux et sous-totaux (le filtrage se fait ailleurs)', function () use ($mapping) {
    $path = writeTempCsv(
        "Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1\n" .
        "40;FOURNISSEURS ET COMPTES RATTACHÉS;;;;\n" .
        "401MCI000000;MCI;0,00;152536,95;0,00;0,00\n" .
        ";TOTAL GÉNÉRAL;;;;\n"
    );

    $rows = CsvBalanceFileReader::read($path, $mapping);

    expect($rows)->toHaveCount(3)
        ->and($rows[1]['account_code'])->toBe('401MCI000000');

    unlink($path);
});

it('ignore la première ligne seulement si hasHeaderRow est vrai', function () use ($mapping) {
    $path = writeTempCsv("401MCI000000;MCI;0,00;152536,95;0,00;0,00\n");

    $rows = CsvBalanceFileReader::read($path, $mapping, hasHeaderRow: false);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['account_code'])->toBe('401MCI000000');

    unlink($path);
});

it('refuse un fichier introuvable', function () use ($mapping) {
    expect(fn () => CsvBalanceFileReader::read('/chemin/inexistant.csv', $mapping))
        ->toThrow(InvalidArgumentException::class);
});
