<?php

use App\Mail\CirculationInvitationMail;
use Illuminate\Support\Carbon;

it('contient le fournisseur, les entités et le lien du portail, sans révéler notre solde', function () {
    $mail = new CirculationInvitationMail(
        supplierName: 'MCI',
        entityNames: ['ECOGWADA'],
        portalUrl: 'https://example.test/portail/abc123',
        dueDate: Carbon::parse('2026-01-31'),
    );

    $rendered = $mail->render();

    expect($rendered)
        ->toContain('MCI')
        ->toContain('ECOGWADA')
        ->toContain('https://example.test/portail/abc123')
        ->toContain('31/01/2026')
        ->not->toContain('152 536,95 €');
});

it('a un sujet en français', function () {
    $mail = new CirculationInvitationMail(
        supplierName: 'MCI',
        entityNames: ['ECOGWADA'],
        portalUrl: 'https://example.test/portail/abc123',
        dueDate: Carbon::parse('2026-01-31'),
    );

    expect($mail->envelope()->subject)->toContain('solde');
});

it('insère le nom de l\'entité entre parenthèses dans l\'objet par défaut', function () {
    $mail = new CirculationInvitationMail(
        supplierName: 'MCI',
        entityNames: ['ECOGWADA'],
        portalUrl: 'https://example.test/portail/abc123',
        dueDate: Carbon::parse('2026-01-31'),
        customSubject: 'Circularisation des comptes fournisseurs - Arrêté au 31/12/2026',
    );

    expect($mail->envelope()->subject)
        ->toBe('Circularisation des comptes fournisseurs (ECOGWADA) - Arrêté au 31/12/2026');
});

it('liste toutes les entités d\'une demande multi-entités, sans doublon', function () {
    $mail = new CirculationInvitationMail(
        supplierName: 'MCI',
        entityNames: ['ECOGWADA', 'ECOCOM', 'ECOGWADA'],
        portalUrl: 'https://example.test/portail/abc123',
        dueDate: Carbon::parse('2026-01-31'),
        customSubject: 'Circularisation des comptes fournisseurs - Arrêté au 31/12/2026',
    );

    expect($mail->envelope()->subject)
        ->toBe('Circularisation des comptes fournisseurs (ECOGWADA, ECOCOM) - Arrêté au 31/12/2026');
});
