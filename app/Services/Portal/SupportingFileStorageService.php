<?php

namespace App\Services\Portal;

use App\Models\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Dépôt de la pièce justificative fournisseur (CLAUDE.md §5 étape 4/5, §11) :
 * validation du type réel du contenu (pas seulement l'extension), stockage
 * sur le disque privé (jamais public — CLAUDE.md §13) dans l'arborescence
 * Circularisation/<période>/<entité>/, avec un nom de fichier normalisé.
 *
 * Limite connue : aucun moteur antivirus n'est branché (CLAUDE.md §5 étape 5
 * mentionne un contrôle antivirus) ; les fichiers sont marqués 'not_scanned'
 * en attendant une intégration dédiée.
 */
class SupportingFileStorageService
{
    private const ALLOWED_MIMES = [
        'application/pdf',
        'text/csv',
        'text/plain',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    public function store(UploadedFile $uploadedFile, string $period, string $entityName, string $supplierName): File
    {
        $mime = $uploadedFile->getMimeType();

        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'file' => 'Format de fichier non autorisé : seuls les PDF, Excel et CSV sont acceptés.',
            ]);
        }

        $extension = $uploadedFile->getClientOriginalExtension() ?: $uploadedFile->extension();
        $normalizedName = $this->normalizedFileName($period, $entityName, $supplierName, $extension);
        $directory = 'Circularisation/'.$period.'/'.$this->sanitizeForPath($entityName);

        $storageKey = $uploadedFile->storeAs($directory, $normalizedName, 'local');

        return File::create([
            'storage_key' => $storageKey,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'normalized_name' => $normalizedName,
            'mime' => $mime,
            'size' => $uploadedFile->getSize(),
            'checksum' => hash_file('sha256', $uploadedFile->getRealPath()),
            'scan_status' => 'not_scanned',
        ]);
    }

    private function normalizedFileName(string $period, string $entityName, string $supplierName, string $extension): string
    {
        return sprintf(
            '%s_%s_%s.%s',
            $period,
            $this->sanitizeForPath($entityName),
            $this->sanitizeForPath($supplierName),
            $extension,
        );
    }

    private function sanitizeForPath(string $value): string
    {
        return preg_replace('/[^A-Za-z0-9\-]+/', '_', trim($value));
    }
}
