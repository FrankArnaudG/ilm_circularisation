<?php

use App\Support\Money;

it('formate un montant positif en euros avec séparateur de milliers', function () {
    expect(Money::formatEuros(15253695))->toBe('152 536,95 €');
});

it('formate un montant négatif avec le signe moins', function () {
    expect(Money::formatEuros(-43400))->toBe('-434,00 €');
});

it('formate zéro', function () {
    expect(Money::formatEuros(0))->toBe('0,00 €');
});

it('formate un montant sans milliers', function () {
    expect(Money::formatEuros(1000))->toBe('10,00 €');
});
