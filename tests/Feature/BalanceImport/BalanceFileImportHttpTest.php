<?php

use App\Models\BalanceLine;
use App\Models\Entity;
use App\Models\User;

function tempCsvBalanceFile(): string
{
    $path = tempnam(sys_get_temp_dir(), 'balance_').'.csv';

    file_put_contents($path,
        "Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur N-1\n".
        "401MCI000000;MCI;0,00;152536,95;0,00;0,00\n".
        ";TOTAL GÉNÉRAL;;;;\n"
    );

    return $path;
}

it('importe un fichier CSV déposé et affecte les comptes déjà connus', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);

    $csvPath = tempCsvBalanceFile();
    $file = new \Illuminate\Http\UploadedFile($csvPath, 'balance.csv', 'text/csv', null, true);

    $response = $this->actingAs($user)->post(route('balances.import.store'), [
        'entity_id' => $entity->id,
        'period_start' => '01/11/2026',
        'period_end' => '30/11/2026',
        'file' => $file,
    ]);

    $response->assertRedirect(route('balances.create'));
    $response->assertSessionHas('status');

    $line = BalanceLine::where('account_code', '401MCI000000')->firstOrFail();
    expect($line->signed_balance)->toBe(15253695)
        ->and($line->import->entity_id)->toBe($entity->id)
        ->and($line->import->period)->toBe('2026-11');

    unlink($csvPath);
});

it('rejette un dépôt de fichier sans entité choisie', function () {
    $user = User::factory()->create();

    $csvPath = tempCsvBalanceFile();
    $file = new \Illuminate\Http\UploadedFile($csvPath, 'balance.csv', 'text/csv', null, true);

    $this->actingAs($user)->post(route('balances.import.store'), [
        'period_start' => '01/11/2026',
        'period_end' => '30/11/2026',
        'file' => $file,
    ])->assertInvalid('entity_id');

    unlink($csvPath);
});

it('redirige vers le formulaire de connexion pour un visiteur anonyme (import fichier)', function () {
    $this->post(route('balances.import.store'), [])->assertRedirect(route('login'));
});
