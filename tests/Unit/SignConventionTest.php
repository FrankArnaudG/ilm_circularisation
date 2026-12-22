<?php

use App\Services\Reconciliation\SignConvention;

it('un solde créditeur Pennylane (dette envers le fournisseur) devient positif', function () {
    // Cas MCI au 31/12/2025 : compte 401MCI000000, solde Pennylane 152 536,95 € créditeur.
    expect(SignConvention::fromDebitCredit(debitCents: 0, creditCents: 15253695))
        ->toBe(15253695);
});

it('un solde débiteur (créance/avoir) devient négatif', function () {
    expect(SignConvention::fromDebitCredit(debitCents: 5000, creditCents: 0))
        ->toBe(-5000);
});

it('un solde nul reste à zéro', function () {
    expect(SignConvention::fromDebitCredit(debitCents: 0, creditCents: 0))
        ->toBe(0);
});

it('NOUS_DEVONS devient un montant positif', function () {
    expect(SignConvention::fromDeclaredDirection('NOUS_DEVONS', 25404257))
        ->toBe(25404257);
});

it('IL_NOUS_DOIT devient un montant négatif', function () {
    expect(SignConvention::fromDeclaredDirection('IL_NOUS_DOIT', 5000))
        ->toBe(-5000);
});

it('NUL devient zéro quel que soit le montant saisi', function () {
    expect(SignConvention::fromDeclaredDirection('NUL', 9999))
        ->toBe(0);
});

it('refuse une direction inconnue', function () {
    expect(fn () => SignConvention::fromDeclaredDirection('AUTRE_CHOSE', 100))
        ->toThrow(InvalidArgumentException::class);
});

it('calcule l\'écart = solde compta - solde fournisseur normalisé (cas MCI 31/12/2025)', function () {
    $soldeCompta = SignConvention::fromDebitCredit(0, 15253695); // Pennylane : 152 536,95 €
    $soldeFournisseur = SignConvention::fromDeclaredDirection('NOUS_DEVONS', 25404257); // Relevé MCI : 254 042,57 €

    $ecart = SignConvention::gap($soldeCompta, $soldeFournisseur);

    expect($ecart)->toBe(-10150562); // -101 505,62 €, décalage des 4 virements de janvier
});

it('diagnostique Réciproque si l\'écart est dans la tolérance par défaut de 0,05 €', function () {
    expect(SignConvention::isWithinTolerance(gapCents: 5, toleranceCents: 5))->toBeTrue()
        ->and(SignConvention::isWithinTolerance(gapCents: -5, toleranceCents: 5))->toBeTrue()
        ->and(SignConvention::isWithinTolerance(gapCents: 6, toleranceCents: 5))->toBeFalse();
});
