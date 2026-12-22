<?php

use App\Services\BalanceImport\PennylaneRowClassifier;

it('reconnaît une ligne de compte fournisseur normale (401...)', function () {
    expect(PennylaneRowClassifier::isTotalOrSubtotalLine('401MCI000000', 'MCI'))->toBeFalse()
        ->and(PennylaneRowClassifier::isTotalOrSubtotalLine('401100011000', 'chronopost'))->toBeFalse();
});

it('exclut la ligne de sous-total de section "40 - FOURNISSEURS ET COMPTES RATTACHÉS"', function () {
    expect(PennylaneRowClassifier::isTotalOrSubtotalLine('40', 'FOURNISSEURS ET COMPTES RATTACHÉS'))
        ->toBeTrue();
});

it('exclut les lignes "TOTAL BILAN" et "TOTAL GÉNÉRAL"', function () {
    expect(PennylaneRowClassifier::isTotalOrSubtotalLine('', 'TOTAL BILAN'))->toBeTrue()
        ->and(PennylaneRowClassifier::isTotalOrSubtotalLine('', 'TOTAL GÉNÉRAL'))->toBeTrue()
        ->and(PennylaneRowClassifier::isTotalOrSubtotalLine('', 'Total Général'))->toBeTrue();
});

it('exclut une ligne sans code de compte exploitable', function () {
    expect(PennylaneRowClassifier::isTotalOrSubtotalLine('', 'Quelque chose'))->toBeTrue();
});

it('considère un solde comme significatif au-dessus du seuil', function () {
    expect(PennylaneRowClassifier::isSignificant(balanceCents: 1500, thresholdCents: 1000))->toBeTrue()
        ->and(PennylaneRowClassifier::isSignificant(balanceCents: -1500, thresholdCents: 1000))->toBeTrue()
        ->and(PennylaneRowClassifier::isSignificant(balanceCents: 500, thresholdCents: 1000))->toBeFalse();
});

it('exclut un solde à zéro sauf option explicite pour inclure les comptes à zéro avec mouvements', function () {
    expect(PennylaneRowClassifier::isSignificant(balanceCents: 0, thresholdCents: 1000))->toBeFalse()
        ->and(PennylaneRowClassifier::isSignificant(balanceCents: 0, thresholdCents: 1000, hasMovements: true, includeZeroWithMovements: true))
        ->toBeTrue()
        ->and(PennylaneRowClassifier::isSignificant(balanceCents: 0, thresholdCents: 1000, hasMovements: true, includeZeroWithMovements: false))
        ->toBeFalse();
});
