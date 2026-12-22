<?php

use App\Services\BalanceImport\FrenchAmountParser;

it('convertit un montant français simple en centimes entiers', function () {
    expect(FrenchAmountParser::parseToCents('152536,95'))->toBe(15253695);
});

it('gère le cas réel MCI au 31/12/2025 (relevé fournisseur)', function () {
    expect(FrenchAmountParser::parseToCents('254042,57'))->toBe(25404257);
});

it('gère le cas réel MCI au 10/12/2026 (solde Pennylane = factures ouvertes)', function () {
    expect(FrenchAmountParser::parseToCents('36785,42'))->toBe(3678542)
        ->and(FrenchAmountParser::parseToCents('36505,42') + FrenchAmountParser::parseToCents('280,00'))
        ->toBe(3678542);
});

it('tolère les espaces normaux et insécables comme séparateur de milliers', function () {
    expect(FrenchAmountParser::parseToCents('152 536,95'))->toBe(15253695)
        ->and(FrenchAmountParser::parseToCents("152\u{A0}536,95"))->toBe(15253695);
});

it('gère un montant à zéro', function () {
    expect(FrenchAmountParser::parseToCents('0,00'))->toBe(0);
});

it('gère un montant négatif', function () {
    expect(FrenchAmountParser::parseToCents('-434,00'))->toBe(-43400);
});

it('gère les quatre virements du décalage de paiement MCI (cas PAIEMENT_EN_TRANSIT)', function () {
    $virements = ['46146,00', '2100,00', '52825,62', '434,00'];

    $total = array_sum(array_map(FrenchAmountParser::parseToCents(...), $virements));

    expect($total)->toBe(10150562); // 101 505,62 €
});

it('accepte un montant rond sans partie décimale (ex. saisie portail "10000")', function () {
    expect(FrenchAmountParser::parseToCents('10000'))->toBe(1000000)
        ->and(FrenchAmountParser::parseToCents('-350'))->toBe(-35000);
});

it('refuse un montant mal formé', function () {
    expect(fn () => FrenchAmountParser::parseToCents('abc'))
        ->toThrow(InvalidArgumentException::class);
});

it('refuse un montant avec un point comme séparateur décimal (ambigu en export français)', function () {
    expect(fn () => FrenchAmountParser::parseToCents('152536.95'))
        ->toThrow(InvalidArgumentException::class);
});

it('refuse une chaîne vide', function () {
    expect(fn () => FrenchAmountParser::parseToCents(''))
        ->toThrow(InvalidArgumentException::class);
});

it('ne retourne jamais un flottant', function () {
    $result = FrenchAmountParser::parseToCents('10,10');

    expect($result)->toBeInt();
});
