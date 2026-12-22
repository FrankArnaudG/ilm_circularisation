<?php

namespace App\Services\Campaign;

use App\Models\Campaign;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Export du dossier de circularisation (CLAUDE.md §5 étape 8, §9) : un PDF
 * de synthèse (compteurs par statut, montant total en écart) et un Excel
 * détaillé (une ligne par déclaration fournisseur × entité).
 *
 * Limite connue : pas d'archive des justificatifs jointe (CLAUDE.md §9
 * mentionne « archive des justificatifs ») — les pièces restent
 * téléchargeables individuellement depuis l'écran de rapprochement.
 */
class CampaignExportService
{
    private const STATUS_ORDER = [
        'NON_ENVOYE', 'ENVOYE', 'OUVERT',
        'RECIPROQUE', 'ECART_A_JUSTIFIER', 'ECART_EXPLIQUE', 'ECART_NON_EXPLIQUE', 'VALIDE',
    ];

    public function summaryPdf(Campaign $campaign): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('exports.campaign-summary', $this->buildSummaryData($campaign));
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSummaryData(Campaign $campaign): array
    {
        $campaign->loadMissing('requests.supplier', 'requests.lines.entity');

        $lines = $campaign->requests->flatMap(fn ($request) => $request->lines->map(
            fn ($line) => ['line' => $line, 'request' => $request],
        ));

        $countsByStatus = [];
        foreach (self::STATUS_ORDER as $status) {
            $countsByStatus[$status] = $lines->filter(fn (array $row) => $row['line']->status === $status)->count();
        }

        $totalGapCents = (int) $lines
            ->filter(fn (array $row) => in_array($row['line']->status, ['ECART_A_JUSTIFIER', 'ECART_EXPLIQUE', 'ECART_NON_EXPLIQUE'], true))
            ->sum(fn (array $row) => abs($row['line']->gap ?? 0));

        return [
            'campaign' => $campaign,
            'countsByStatus' => $countsByStatus,
            'totalGapFormatted' => Money::formatEuros($totalGapCents),
            'rows' => $lines->map(fn (array $row) => [
                'supplier' => $row['request']->supplier->unified_name,
                'entity' => $row['line']->entity->name,
                'book_balance' => Money::formatEuros($row['line']->book_balance_snapshot),
                'declared_balance' => Money::formatEuros($row['line']->normalized_balance ?? 0),
                'gap' => Money::formatEuros($row['line']->gap ?? 0),
                'status' => $row['line']->status,
            ])->values(),
        ];
    }

    public function detailedExcel(Campaign $campaign): Spreadsheet
    {
        $campaign->loadMissing('requests.supplier', 'requests.lines.entity');

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Circularisation '.$campaign->period);

        $headers = [
            'Fournisseur', 'Entité', 'Solde comptable (€)', 'Solde déclaré (€)', 'Sens déclaré',
            'Écart (€)', 'Statut', 'Note interne', 'Validé par', 'Validé le',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $rowIndex = 2;

        foreach ($campaign->requests as $request) {
            foreach ($request->lines as $line) {
                $sheet->fromArray([
                    $request->supplier->unified_name,
                    $line->entity->name,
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
        }

        return $spreadsheet;
    }
}
