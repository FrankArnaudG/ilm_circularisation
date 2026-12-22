<?php

use App\Models\AccountMapping;
use App\Models\Entity;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function makeReferentialXlsx(array $rows): UploadedFile
{
    $headers = [
        'Société', 'supplier name', 'supplier siret', 'Auxiliary account', 'Contact email',
    ];

    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray($headers, null, 'A1', true);

    foreach ($rows as $i => $row) {
        $sheet->fromArray($row, null, 'A'.($i + 2), true);
    }

    $path = tempnam(sys_get_temp_dir(), 'referentiel_xlsx_').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    return new UploadedFile(
        $path,
        'fournisseurs.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true
    );
}

it('importe les fournisseurs et crée les entités manquantes depuis le fichier référentiel', function () {
    $user = User::factory()->create();

    $file = makeReferentialXlsx([
        ['ECOGWADA.xlsx', 'mci telecom', '12345678900012', 'FMCITEL', 'jean@mci.example'],
    ]);

    $response = $this->actingAs($user)->post(route('referentiel.suppliers.import'), [
        'file' => $file,
    ]);

    unlink($file->getRealPath());

    $response->assertRedirect(route('referentiel.index'));
    $response->assertSessionHas('status');

    expect(Entity::where('name', 'ECOGWADA')->exists())->toBeTrue();

    $supplier = Supplier::where('unified_name', 'mci telecom')->first();
    $primaryContact = $supplier->contacts->firstWhere('role', 'primary');

    expect($supplier)->not->toBeNull()
        ->and($supplier->siret)->toBe('12345678900012')
        ->and($primaryContact?->email)->toBe('jean@mci.example');

    $entity = Entity::where('name', 'ECOGWADA')->first();
    expect(AccountMapping::where('entity_id', $entity->id)->where('account_code', 'FMCITEL')->first()?->supplier_id)
        ->toBe($supplier->id);
});

it('ignore les lignes sans email de contact', function () {
    $user = User::factory()->create();
    Entity::factory()->create(['name' => 'ECOGWADA']);

    $file = makeReferentialXlsx([
        ['ECOGWADA.xlsx', 'fournisseur sans email', '', '', ''],
    ]);

    $response = $this->actingAs($user)->post(route('referentiel.suppliers.import'), [
        'file' => $file,
    ]);

    unlink($file->getRealPath());

    $response->assertRedirect(route('referentiel.index'));

    expect(Supplier::where('unified_name', 'fournisseur sans email')->exists())->toBeFalse();
});

it('ne duplique pas un fournisseur déjà existant (comparaison insensible à la casse)', function () {
    $user = User::factory()->create();
    Entity::factory()->create(['name' => 'ECOGWADA']);
    $existing = Supplier::factory()->create(['unified_name' => 'MCI Telecom']);
    $existing->contacts()->create(['email' => 'déjà@la.com', 'role' => 'primary']);

    $file = makeReferentialXlsx([
        ['ECOGWADA.xlsx', 'mci telecom', '', '', 'nouveau@mci.example'],
    ]);

    $this->actingAs($user)->post(route('referentiel.suppliers.import'), [
        'file' => $file,
    ]);

    unlink($file->getRealPath());

    expect(Supplier::where('unified_name', 'MCI Telecom')->count())->toBe(1);
});

it('rattache à nouveau un compte auxiliaire orphelin (fournisseur recréé après suppression)', function () {
    $user = User::factory()->create();
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);
    AccountMapping::create(['entity_id' => $entity->id, 'account_code' => 'FMCITEL', 'supplier_id' => null]);

    $file = makeReferentialXlsx([
        ['ECOGWADA.xlsx', 'mci telecom', '', 'FMCITEL', 'jean@mci.example'],
    ]);

    $this->actingAs($user)->post(route('referentiel.suppliers.import'), [
        'file' => $file,
    ]);

    unlink($file->getRealPath());

    $supplier = Supplier::where('unified_name', 'mci telecom')->first();

    expect(AccountMapping::where('entity_id', $entity->id)->where('account_code', 'FMCITEL')->count())->toBe(1)
        ->and(AccountMapping::where('entity_id', $entity->id)->where('account_code', 'FMCITEL')->first()?->supplier_id)
        ->toBe($supplier->id);
});

it('redirige un invité vers la connexion', function () {
    $this->post(route('referentiel.suppliers.import'))->assertRedirect(route('login'));
});
