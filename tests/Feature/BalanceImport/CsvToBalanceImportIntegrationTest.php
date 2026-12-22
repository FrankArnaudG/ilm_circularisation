<?php

use App\Models\Entity;
use App\Models\User;
use App\Services\BalanceImport\BalanceImportService;
use App\Services\BalanceImport\CsvBalanceFileReader;

it('importe un vrai fichier CSV ECOGWADA de bout en bout', function () {
    $csvPath = tempnam(sys_get_temp_dir(), 'ecogwada_');
    file_put_contents($csvPath,
        "Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1\n" .
        "40;FOURNISSEURS ET COMPTES RATTACHÉS;;;;\n" .
        "401MCI000000;MCI;0,00;152536,95;0,00;0,00\n" .
        "401100011000;chronopost;0,00;1200,00;0,00;1200,00\n" .
        "401CHRONOPO;CHRONOPOST;0,00;300,00;0,00;0,00\n" .
        ";TOTAL GÉNÉRAL;;;;\n"
    );

    $columnMapping = [
        'account_code' => 0,
        'label' => 1,
        'debit_current' => 2,
        'credit_current' => 3,
        'debit_previous' => 4,
        'credit_previous' => 5,
    ];

    $rows = CsvBalanceFileReader::read($csvPath, $columnMapping);

    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);
    $user = User::factory()->create();

    $import = app(BalanceImportService::class)->import(
        entity: $entity,
        period: '2025-12',
        user: $user,
        filename: basename($csvPath),
        rows: $rows,
    );

    expect($import->lines)->toHaveCount(3);

    $mciLine = $import->lines->firstWhere('account_code', '401MCI000000');
    expect($mciLine->signed_balance)->toBe(15253695) // 152 536,95 €
        ->and($mciLine->supplier_id)->toBeNull(); // pas encore affecté

    $chronopostLine = $import->lines->firstWhere('account_code', '401100011000');
    expect($chronopostLine->signed_balance)->toBe(120000)
        ->and($chronopostLine->prev_signed_balance)->toBe(120000); // pas de mouvement

    unlink($csvPath);
});
