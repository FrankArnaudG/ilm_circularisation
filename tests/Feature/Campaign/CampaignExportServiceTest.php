<?php

use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Models\Entity;
use App\Models\Supplier;
use App\Services\Campaign\CampaignExportService;

function createExportableCampaign(): Campaign
{
    $campaign = Campaign::factory()->create(['period' => '2025-12', 'status' => 'closed']);
    $supplier = Supplier::factory()->create(['unified_name' => 'MCI']);
    $entity = Entity::factory()->create(['name' => 'ECOGWADA']);

    $request = CirculationRequest::factory()->create([
        'campaign_id' => $campaign->id,
        'supplier_id' => $supplier->id,
    ]);

    CirculationLine::factory()->create([
        'request_id' => $request->id,
        'entity_id' => $entity->id,
        'book_balance_snapshot' => 15253695,
        'normalized_balance' => 15253695,
        'gap' => 0,
        'status' => 'RECIPROQUE',
    ]);

    return $campaign;
}

it('génère un PDF de synthèse valide pour la campagne', function () {
    $campaign = createExportableCampaign();

    $pdf = app(CampaignExportService::class)->summaryPdf($campaign);

    expect(str_starts_with($pdf->output(), '%PDF'))->toBeTrue();
});

it('inclut le fournisseur, l\'entité et le statut dans la vue de synthèse', function () {
    $campaign = createExportableCampaign();

    $data = app(CampaignExportService::class)->buildSummaryData($campaign);
    $html = view('exports.campaign-summary', $data)->render();

    expect($html)->toContain('MCI')
        ->toContain('ECOGWADA')
        ->toContain('RECIPROQUE');
});

it('génère un classeur Excel détaillé avec une ligne par déclaration', function () {
    $campaign = createExportableCampaign();

    $spreadsheet = app(CampaignExportService::class)->detailedExcel($campaign);
    $sheet = $spreadsheet->getActiveSheet();

    $values = [];
    foreach ($sheet->getRowIterator() as $row) {
        $cells = [];
        foreach ($row->getCellIterator() as $cell) {
            $cells[] = (string) $cell->getValue();
        }
        $values[] = implode('|', $cells);
    }

    $flat = implode('|', $values);

    expect($flat)->toContain('MCI')
        ->toContain('ECOGWADA')
        ->toContain('RECIPROQUE');
});
