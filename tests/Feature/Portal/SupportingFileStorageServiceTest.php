<?php

use App\Services\Portal\SupportingFileStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('local');
});

it('stocke un PDF sur le disque privé avec un nom normalisé', function () {
    $upload = UploadedFile::fake()->create('releve-mci.pdf', 100, 'application/pdf');

    $file = app(SupportingFileStorageService::class)->store($upload, '2025-12', 'ECOGWADA', 'MCI');

    expect($file->normalized_name)->toBe('2025-12_ECOGWADA_MCI.pdf')
        ->and($file->mime)->toBe('application/pdf')
        ->and($file->original_name)->toBe('releve-mci.pdf')
        ->and($file->checksum)->not->toBeEmpty();

    Storage::disk('local')->assertExists($file->storage_key);
});

it('range le fichier dans l\'arborescence Circularisation/<période>/<entité>/', function () {
    $upload = UploadedFile::fake()->create('releve.pdf', 100, 'application/pdf');

    $file = app(SupportingFileStorageService::class)->store($upload, '2025-12', 'ECOGWADA', 'MCI');

    expect($file->storage_key)->toStartWith('Circularisation/2025-12/ECOGWADA/');
});

it('refuse un type de fichier non autorisé même avec une extension trompeuse', function () {
    $upload = UploadedFile::fake()->create('script.pdf', 10, 'application/x-php');

    expect(fn () => app(SupportingFileStorageService::class)->store($upload, '2025-12', 'ECOGWADA', 'MCI'))
        ->toThrow(ValidationException::class);
});

it('accepte un CSV', function () {
    $upload = UploadedFile::fake()->createWithContent('releve.csv', "a;b\n1;2");

    $file = app(SupportingFileStorageService::class)->store($upload, '2025-12', 'ECOGWADA', 'MCI');

    expect($file->normalized_name)->toBe('2025-12_ECOGWADA_MCI.csv');
});
