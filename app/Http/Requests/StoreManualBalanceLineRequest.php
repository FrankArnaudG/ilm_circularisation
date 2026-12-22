<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreManualBalanceLineRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Compte et libellé ne sont plus saisis : ils sont déduits du
            // rattachement fournisseur<->société existant (AccountMapping),
            // cf. BalanceImportController::storeManual.
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            // Requis seulement si le fournisseur est rattaché à plusieurs sociétés.
            'entity_id' => ['nullable', 'integer', 'exists:entities,id'],
            // Intervalle libre jour/mois/année, saisi au format jj/mm/aaaa
            // (pas « date » générique : strtotime interprète "01/11/2026" en
            // mois/jour à l'américaine).
            'period_start' => ['required', 'date_format:d/m/Y'],
            'period_end' => ['required', 'date_format:d/m/Y'],
            // Format décimal français : virgule, pas de séparateur de milliers
            // (FrenchAmountParser), signe optionnel. Les centimes sont
            // optionnels (un montant rond comme "500000" est accepté).
            'signed_balance' => ['required', 'regex:/^-?[\d\s]+(,\d{2})?$/'],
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
            'signed_balance.regex' => 'Le montant doit être au format français, ex. 1 200,50 ou -350,00.',
        ];
    }
}
