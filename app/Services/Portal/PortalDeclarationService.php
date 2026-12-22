<?php

namespace App\Services\Portal;

use App\Models\CirculationRequest;
use App\Services\BalanceImport\FrenchAmountParser;
use App\Services\Reconciliation\SignConvention;
use Illuminate\Support\Facades\DB;

/**
 * Traitement de la déclaration de solde faite par le fournisseur sur le
 * portail public (CLAUDE.md §5, étape 4 / §7) : le fournisseur indique son
 * propre solde (jamais le nôtre), que l'on compare ensuite au solde figé
 * dans la campagne pour calculer l'écart et le statut de rapprochement.
 */
class PortalDeclarationService
{
    public function __construct(private SupportingFileStorageService $fileStorage) {}

    /**
     * @param  array<int, array{direction: string, amount: string, file?: ?\Illuminate\Http\UploadedFile}>  $declarationsByLineId
     */
    public function submit(CirculationRequest $request, array $declarationsByLineId, ?string $comment): void
    {
        DB::transaction(function () use ($request, $declarationsByLineId, $comment) {
            $toleranceCents = $request->campaign->tolerance_cents;

            foreach ($request->lines as $line) {
                $declaration = $declarationsByLineId[$line->id] ?? null;

                if ($declaration === null) {
                    continue;
                }

                $declaredAmountCents = FrenchAmountParser::parseToCents($declaration['amount']);
                $normalizedBalance = SignConvention::fromDeclaredDirection($declaration['direction'], $declaredAmountCents);
                $gap = SignConvention::gap($line->book_balance_snapshot, $normalizedBalance);
                $status = SignConvention::isWithinTolerance($gap, $toleranceCents) ? 'RECIPROQUE' : 'ECART_A_JUSTIFIER';

                $fileId = $line->file_id;

                if (! empty($declaration['file'])) {
                    $storedFile = $this->fileStorage->store(
                        $declaration['file'],
                        $request->period ?? $request->campaign->period,
                        $line->entity->name,
                        $request->supplier->unified_name,
                    );

                    $fileId = $storedFile->id;
                }

                $line->update([
                    'declared_direction' => $declaration['direction'],
                    'declared_amount' => $declaredAmountCents,
                    'normalized_balance' => $normalizedBalance,
                    'gap' => $gap,
                    'status' => $status,
                    'comment' => $comment,
                    'file_id' => $fileId,
                ]);
            }
        });
    }
}
