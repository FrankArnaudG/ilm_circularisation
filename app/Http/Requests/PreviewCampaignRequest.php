<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Étape « prévisualiser » : la date limite de réponse n'est plus demandée ici
 * (déplacée sur l'écran de prévisualisation lui-même, en même temps que
 * Cc/objet/message — voir StoreCampaignRequest pour sa validation à l'envoi
 * réel).
 */
class PreviewCampaignRequest extends FormRequest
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
            'line_ids' => ['required', 'array', 'min:1'],
            'line_ids.*' => ['integer', 'exists:balance_lines,id'],
            'cutoff_date' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'line_ids.required' => 'Sélectionne au moins une ligne de balance.',
        ];
    }

    /**
     * @return array<int, int>
     */
    public function lineIds(): array
    {
        return array_map('intval', $this->validated('line_ids'));
    }
}
