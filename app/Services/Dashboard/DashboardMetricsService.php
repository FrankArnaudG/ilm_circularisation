<?php

namespace App\Services\Dashboard;

use App\Models\Campaign;
use App\Models\CirculationLine;

/**
 * Agrège les indicateurs du tableau de bord (CLAUDE.md §5) : état des
 * campagnes, répartition des lignes de circularisation par statut, et
 * montant total des écarts à justifier.
 */
class DashboardMetricsService
{
    /**
     * @return array{
     *     campaigns_by_status: \Illuminate\Support\Collection<string, int>,
     *     lines_by_status: \Illuminate\Support\Collection<string, int>,
     *     total_outstanding_gap_cents: int,
     *     recent_campaigns: \Illuminate\Support\Collection<int, Campaign>,
     * }
     */
    public function summary(): array
    {
        $campaignsByStatus = Campaign::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $linesByStatus = CirculationLine::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalOutstandingGapCents = (int) CirculationLine::where('status', 'ECART_A_JUSTIFIER')
            ->get()
            ->sum(fn (CirculationLine $line) => abs($line->gap ?? 0));

        $recentCampaigns = Campaign::withCount('requests')
            ->latest('id')
            ->take(5)
            ->get();

        return [
            'campaigns_by_status' => $campaignsByStatus,
            'lines_by_status' => $linesByStatus,
            'total_outstanding_gap_cents' => $totalOutstandingGapCents,
            'recent_campaigns' => $recentCampaigns,
        ];
    }
}
