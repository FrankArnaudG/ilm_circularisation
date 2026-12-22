<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCampaignRequest extends FormRequest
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
            // Sélection explicite, ligne de balance par ligne de balance :
            // jamais "tout le fournisseur" ou "toute la période"
            // implicitement — chaque id coché sur l'écran de création.
            'line_ids' => ['required', 'array', 'min:1'],
            'line_ids.*' => ['integer', 'exists:balance_lines,id'],
            'cutoff_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:cutoff_date'],
            // Édition ponctuelle du contenu de l'e-mail avant envoi (non
            // persistée comme modèle par défaut) ; optionnelle, l'e-mail
            // standard reste utilisé si laissée vide.
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            // "À" ponctuel, édité ligne par ligne sur l'écran de
            // prévisualisation (balance_line_id => e-mail) : jamais une
            // seule adresse appliquée à tout le lot sélectionné. Et liste de
            // Cc (équipe interne), éditable pour cet envoi — voir
            // CampaignInvitationService.
            'to_overrides' => ['nullable', 'array'],
            'to_overrides.*' => ['nullable', 'email'],
            'cc_emails' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'line_ids.required' => 'Sélectionne au moins une ligne de balance.',
            'due_date.after_or_equal' => 'La date limite doit être postérieure ou égale à la date d\'arrêté.',
        ];
    }

    /**
     * @return array<int, int>
     */
    public function lineIds(): array
    {
        return array_map('intval', $this->validated('line_ids'));
    }

    /**
     * @return array<int, string>
     */
    public function toOverridesByLineId(): array
    {
        return collect($this->validated('to_overrides') ?? [])
            ->filter(fn (?string $email) => filled($email))
            ->mapWithKeys(fn (string $email, int|string $lineId) => [(int) $lineId => $email])
            ->all();
    }
}
