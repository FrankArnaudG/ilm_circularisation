<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreBalanceFileImportRequest extends FormRequest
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
            // Même format jj/mm/aaaa que la saisie manuelle (pas « date »
            // générique : strtotime interprète "01/11/2026" en mois/jour à
            // l'américaine) — voir StoreManualBalanceLineRequest.
            'period_start' => ['required', 'date_format:d/m/Y'],
            'period_end' => ['required', 'date_format:d/m/Y'],
            // Format fixe connu (CLAUDE.md §10) : Compte;Libellé;Débiteur;
            // Créditeur;Débiteur N-1;Créditeur N-1 — pas d'assistant de
            // mappage de colonnes pour cette première version.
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
