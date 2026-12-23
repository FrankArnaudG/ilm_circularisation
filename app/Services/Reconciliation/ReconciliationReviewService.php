<?php

namespace App\Services\Reconciliation;

use App\Models\CirculationLine;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Revue des écarts par l'équipe comptable interne (CLAUDE.md §6) : une ligne
 * en écart doit être explicitement qualifiée (expliquée ou non) avant de
 * pouvoir être validée, sauf si elle est déjà réciproque.
 */
class ReconciliationReviewService
{
    public function markExplained(CirculationLine $line, string $internalNote): void
    {
        $this->assertStatus($line, ['ECART_A_JUSTIFIER'], 'Seul un écart à justifier peut être marqué comme expliqué.');

        $line->update(['status' => 'ECART_EXPLIQUE', 'internal_note' => $internalNote, 'qualification' => 'EXPLIQUE']);
    }

    public function markUnexplained(CirculationLine $line, string $internalNote): void
    {
        $this->assertStatus($line, ['ECART_A_JUSTIFIER'], 'Seul un écart à justifier peut être marqué comme non expliqué.');

        $line->update(['status' => 'ECART_NON_EXPLIQUE', 'internal_note' => $internalNote, 'qualification' => 'NON_EXPLIQUE']);
    }

    public function validate(CirculationLine $line, User $user): void
    {
        $this->assertStatus(
            $line,
            ['RECIPROQUE', 'ECART_EXPLIQUE', 'ECART_NON_EXPLIQUE'],
            'Un écart à justifier doit d\'abord être qualifié (expliqué ou non) avant validation.',
        );

        $line->update([
            'status' => 'VALIDE',
            'validated_by' => $user->id,
            'validated_at' => now(),
        ]);
    }

    /**
     * @param  array<int, string>  $allowedStatuses
     */
    private function assertStatus(CirculationLine $line, array $allowedStatuses, string $message): void
    {
        if (! in_array($line->status, $allowedStatuses, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
