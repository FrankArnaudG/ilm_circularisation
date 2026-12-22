<?php

use App\Services\BalanceImport\PennylaneBalanceRowParser;

it('parse la ligne MCI/ECOGWADA (compte 401MCI000000, créditeur 152 536,95 €)', function () {
    $parsed = PennylaneBalanceRowParser::parse([
        'account_code' => '401MCI000000',
        'label' => 'MCI',
        'debit_current' => '0,00',
        'credit_current' => '152536,95',
        'debit_previous' => '0,00',
        'credit_previous' => '0,00',
    ]);

    expect($parsed->accountCode)->toBe('401MCI000000')
        ->and($parsed->label)->toBe('MCI')
        ->and($parsed->signedBalanceCents)->toBe(15253695)
        ->and($parsed->previousSignedBalanceCents)->toBe(0);
});

it('traite un champ vide comme 0,00', function () {
    $parsed = PennylaneBalanceRowParser::parse([
        'account_code' => '401XYZ',
        'label' => 'Fournisseur Test',
        'debit_current' => '',
        'credit_current' => '',
        'debit_previous' => '',
        'credit_previous' => '',
    ]);

    expect($parsed->signedBalanceCents)->toBe(0)
        ->and($parsed->previousSignedBalanceCents)->toBe(0);
});

it('gère un solde débiteur (créance/avance chez le fournisseur)', function () {
    $parsed = PennylaneBalanceRowParser::parse([
        'account_code' => '401ABC',
        'label' => 'Fournisseur Avance',
        'debit_current' => '500,00',
        'credit_current' => '0,00',
        'debit_previous' => '0,00',
        'credit_previous' => '0,00',
    ]);

    expect($parsed->signedBalanceCents)->toBe(-50000);
});

it('détecte les mouvements quand le solde courant diffère du solde N-1', function () {
    $sansMouvement = PennylaneBalanceRowParser::parse([
        'account_code' => '401ABC',
        'label' => 'Fournisseur Stable',
        'debit_current' => '0,00',
        'credit_current' => '100,00',
        'debit_previous' => '0,00',
        'credit_previous' => '100,00',
    ]);

    $avecMouvement = PennylaneBalanceRowParser::parse([
        'account_code' => '401ABC',
        'label' => 'Fournisseur Actif',
        'debit_current' => '0,00',
        'credit_current' => '0,00',
        'debit_previous' => '0,00',
        'credit_previous' => '100,00',
    ]);

    expect($sansMouvement->hasMovements)->toBeFalse()
        ->and($avecMouvement->hasMovements)->toBeTrue();
});
