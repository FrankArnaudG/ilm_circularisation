<?php

namespace App\Services\Reconciliation;

use App\Models\CirculationLine;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Export de l'écran de rapprochement (CLAUDE.md §9), sur le lot de lignes
 * filtré par l'utilisateur (statut, demande, période) : un PDF de synthèse
 * et un Excel détaillé, sur le même principe que CampaignExportService mais
 * pour un lot de lignes transverse (pas limité à une seule campagne).
 */
class ReconciliationExportService
{
    /**
     * @param  Collection<int, CirculationLine>  $lines
     */
    public function summaryPdf(Collection $lines): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('exports.reconciliation-summary', $this->buildSummaryData($lines));
    }

    /**
     * @param  Collection<int, CirculationLine>  $lines
     * @return array<string, mixed>
     */
    public function buildSummaryData(Collection $lines): array
    {
        $totalGapCents = (int) $lines
            ->filter(fn (CirculationLine $line) => in_array($line->status, ['ECART_A_JUSTIFIER', 'ECART_EXPLIQUE', 'ECART_NON_EXPLIQUE'], true))
            ->sum(fn (CirculationLine $line) => abs($line->gap ?? 0));

        return [
            'totalLines' => $lines->count(),
            'totalGapFormatted' => Money::formatEuros($totalGapCents),
            'rows' => $lines->map(fn (CirculationLine $line) => [
                'supplier' => $line->request->supplier->unified_name,
                'entity' => $line->entity->name,
                'period_start' => $line->period_start ? \Illuminate\Support\Carbon::parse($line->period_start)->format('d/m/Y') : '—',
                'period_end' => $line->period_end ? \Illuminate\Support\Carbon::parse($line->period_end)->format('d/m/Y') : '—',
                'book_balance' => Money::formatEuros($line->book_balance_snapshot),
                'declared_balance' => Money::formatEuros($line->normalized_balance ?? 0),
                'gap' => Money::formatEuros($line->gap ?? 0),
                'status' => $line->status,
            ])->values(),
        ];
    }

    /**
     * @param  Collection<int, CirculationLine>  $lines
     */
    public function detailedExcel(Collection $lines): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rapprochement');

        $headers = [
            'Fournisseur', 'Entité', 'Du', 'Au', 'Solde comptable (€)', 'Solde FRS (€)', 'Sens déclaré',
            'Écart (€)', 'Statut', 'Note interne', 'Validé par', 'Validé le',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $rowIndex = 2;

        foreach ($lines as $line) {
            $sheet->fromArray([
                $line->request->supplier->unified_name,
                $line->entity->name,
                $line->period_start ? \Illuminate\Support\Carbon::parse($line->period_start)->format('d/m/Y') : null,
                $line->period_end ? \Illuminate\Support\Carbon::parse($line->period_end)->format('d/m/Y') : null,
                $line->book_balance_snapshot / 100,
                $line->normalized_balance !== null ? $line->normalized_balance / 100 : null,
                $line->declared_direction,
                $line->gap !== null ? $line->gap / 100 : null,
                $line->status,
                $line->internal_note,
                $line->validator?->name,
                $line->validated_at?->format('d/m/Y H:i'),
            ], null, "A{$rowIndex}");

            $rowIndex++;
        }

        return $spreadsheet;
    }
}
