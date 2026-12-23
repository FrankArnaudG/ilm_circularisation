<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Dépôt de fichier pour l'import multi-fournisseurs avec rapprochement par
 * SIRET (écran d'aperçu bloquant, voir MultiSupplierImportPreview) — règles
 * identiques à {@see StoreBalanceFileImportRequest}, gardées séparées pour ne
 * pas coupler les deux écrans d'import.
 */
class StoreMultiSupplierBalanceFileImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'entity_id' => ['required', 'integer', 'exists:entities,id'],
            'period_start' => ['required', 'date_format:d/m/Y'],
            'period_end' => ['required', 'date_format:d/m/Y'],
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $start = \DateTime::createFromFormat('d/m/Y', (string) $this->input('period_start'));
            $end = \DateTime::createFromFormat('d/m/Y', (string) $this->input('period_end'));

            if ($start && $end && $end < $start) {
                $validator->errors()->add('period_end', 'La date de fin doit être postérieure ou égale à la date de début.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'period_start.date_format' => 'La date de début doit être au format jj/mm/aaaa.',
            'period_end.date_format' => 'La date de fin doit être au format jj/mm/aaaa.',
            'file.mimes' => 'Le fichier doit être un CSV ou un Excel (.csv, .xlsx, .xls).',
        ];
    }
}
