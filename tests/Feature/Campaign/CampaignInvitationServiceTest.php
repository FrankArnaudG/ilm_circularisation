<?php

use App\Mail\CirculationInvitationCcNoticeMail;
use App\Mail\CirculationInvitationMail;
use App\Models\BalanceImport;
use App\Models\BalanceLine;
use App\Models\CirculationRequest;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\SupplierContact;
use App\Models\User;
use App\Services\Campaign\CampaignCreationService;
use App\Services\Campaign\CampaignInvitationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

function seedInvitationBalanceLine(Entity $entity, string $period, User $user, string $accountCode, ?int $supplierId, int $signedBalance): BalanceLine
{
    $import = BalanceImport::factory()->create([
        'entity_id' => $entity->id,
        'period' => $period,
        'imported_by' => $user->id,
    ]);

    return BalanceLine::factory()->create([
        'import_id' => $import->id,
        'account_code' => $accountCode,
        'supplier_id' => $supplierId,
        'signed_balance' => $signedBalance,
    ]);
}

it('envoie une invitation au contact principal et met à jour les statuts', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    SupplierContact::factory()->create([
        'supplier_id' => $supplier->id,
        'email' => 'contact@mci.test',
        'role' => 'primary',
    ]);

    seedInvitationBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $result = app(CampaignCreationService::class)->create(
        period: '2025-12',
        cutoffDate: Carbon::parse('2025-12-31'),
        dueDate: Carbon::parse('2026-01-31'),
        toleranceCents: 5,
    );

    app(CampaignInvitationService::class)->sendForCampaign($result);

    Mail::assertSent(CirculationInvitationMail::class, function (CirculationInvitationMail $mail) {
        return $mail->hasTo('contact@mci.test') && $mail->supplierName === 'MCI';
    });

    $request = CirculationRequest::first();
    expect($request->email_status)->toBe('sent')
        ->and($request->last_sent_at)->not->toBeNull()
        ->and($request->lines->first()->status)->toBe('ENVOYE');
});

it('ajoute les destinataires en Cc ponctuels à l\'e-mail d\'information séparé, sans lien', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    SupplierContact::factory()->create([
        'supplier_id' => $supplier->id,
        'email' => 'contact@mci.test',
        'role' => 'primary',
    ]);

    seedInvitationBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $result = app(CampaignCreationService::class)->create(
        period: '2025-12',
        cutoffDate: Carbon::parse('2025-12-31'),
        dueDate: Carbon::parse('2026-01-31'),
        toleranceCents: 5,
    );

    app(CampaignInvitationService::class)->sendForCampaign($result, ccEmails: ['collegue@interne.test']);

    Mail::assertSent(CirculationInvitationCcNoticeMail::class, function (CirculationInvitationCcNoticeMail $mail) {
        return $mail->hasTo('collegue@interne.test');
    });
});

it('utilise l\'adresse "à" ponctuelle pour un lancement à un seul fournisseur', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    SupplierContact::factory()->create([
        'supplier_id' => $supplier->id,
        'email' => 'contact@mci.test',
        'role' => 'primary',
    ]);

    seedInvitationBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $result = app(CampaignCreationService::class)->create(
        period: '2025-12',
        cutoffDate: Carbon::parse('2025-12-31'),
        dueDate: Carbon::parse('2026-01-31'),
        toleranceCents: 5,
    );

    app(CampaignInvitationService::class)->sendForCampaign($result, toOverride: 'autre@mci.test');

    Mail::assertSent(CirculationInvitationMail::class, function (CirculationInvitationMail $mail) {
        return $mail->hasTo('autre@mci.test');
    });
});

it('applique l\'objet et le message personnalisés pour cet envoi, sans toucher le modèle par défaut', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    SupplierContact::factory()->create([
        'supplier_id' => $supplier->id,
        'email' => 'contact@mci.test',
        'role' => 'primary',
    ]);

    seedInvitationBalanceLine($entity, '2025-12', $user, '401MCI000000', $supplier->id, 15253695);

    $result = app(CampaignCreationService::class)->create(
        period: '2025-12',
        cutoffDate: Carbon::parse('2025-12-31'),
        dueDate: Carbon::parse('2026-01-31'),
        toleranceCents: 5,
    );

    app(CampaignInvitationService::class)->sendForCampaign(
        $result,
        customSubject: 'Objet personnalisé',
        customMessage: 'Message personnalisé pour ce fournisseur.',
    );

    Mail::assertSent(CirculationInvitationMail::class, function (CirculationInvitationMail $mail) {
        return $mail->customSubject === 'Objet personnalisé'
            && $mail->customMessage === 'Message personnalisé pour ce fournisseur.'
            // Le nom de l'entité est toujours inséré automatiquement dans
            // l'objet réellement envoyé, même sur un objet personnalisé
            // (voir CirculationInvitationMail::subjectWithEntity).
            && $mail->envelope()->subject === 'Objet personnalisé (ECOGWADA)';
    });
});

it('ignore un fournisseur sans contact principal et ne modifie pas son statut', function () {
    Mail::fake();

    $user = User::factory()->create();
    $entity = Entity::factory()->create();
    $supplier = Supplier::factory()->create(['unified_name' => 'SANS CONTACT']);

    seedInvitationBalanceLine($entity, '2025-12', $user, '401SC', $supplier->id, 10000);

    $result = app(CampaignCreationService::class)->create(
        period: '2025-12',
        cutoffDate: Carbon::parse('2025-12-31'),
        dueDate: Carbon::parse('2026-01-31'),
        toleranceCents: 5,
    );

    $skipped = app(CampaignInvitationService::class)->sendForCampaign($result);

    Mail::assertNothingSent();

    $request = CirculationRequest::first();
    expect($request->email_status)->toBeNull()
        ->and($request->lines->first()->status)->toBe('NON_ENVOYE')
        ->and($skipped)->toHaveCount(1)
        ->and($skipped[0]['supplier']->unified_name)->toBe('SANS CONTACT');
});
