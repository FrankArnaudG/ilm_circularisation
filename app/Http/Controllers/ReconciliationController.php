<?php

namespace App\Http\Controllers;

use App\Models\BalanceImport;
use App\Models\CirculationLine;
use App\Models\CirculationLineMessageAttachment;
use App\Models\Entity;
use App\Models\Supplier;
use App\Services\Audit\AuditLogger;
use App\Services\Campaign\CampaignClosureService;
use App\Services\Reconciliation\LineConversationService;
use App\Services\Reconciliation\ReconciliationExportService;
use App\Services\Reconciliation\ReconciliationReviewService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReconciliationController extends Controller
{
    private const DECLARED_STATUSES = [
        'RECIPROQUE', 'ECART_A_JUSTIFIER', 'ECART_EXPLIQUE', 'ECART_NON_EXPLIQUE', 'VALIDE',
    ];

    public function index(Request $request): View
    {
        $lines = $this->filteredLines($request);

        return view('reconciliation.index', [
            'lines' => $lines,
            'statusFilter' => $request->query('statut'),
            'requestIdFilter' => $request->filled('request_id') ? $request->query('request_id') : null,
            'dateDebut' => $request->filled('date_debut') ? $request->query('date_debut') : null,
            'dateFin' => $request->filled('date_fin') ? $request->query('date_fin') : null,
            'supplierFilter' => $request->filled('supplier_id') ? $request->query('supplier_id') : null,
            'entityFilter' => $request->filled('entity_id') ? $request->query('entity_id') : null,
            'gapFilter' => $request->filled('ecart') ? $request->query('ecart') : null,
            'suppliers' => Supplier::orderBy('unified_name')->get(),
            'entities' => Entity::orderBy('name')->get(),
        ]);
    }

    /**
     * Filtre partagé entre l'écran et les exports (PDF/Excel) : mêmes statut,
     * demande et période que ce que l'utilisateur voit à l'écran.
     *
     * @return Collection<int, CirculationLine>
     */
    private function filteredLines(Request $request): Collection
    {
        // filled() (et non query() seul) : un <select>/<input> vide envoie
        // tout de même son nom avec une valeur vide ("supplier_id=") lors
        // d'une soumission de formulaire — ce n'est pas un filtre à
        // appliquer, mais l'absence de filtre.
        $statusFilter = $request->query('statut');
        $requestIdFilter = $request->filled('request_id') ? $request->query('request_id') : null;
        $dateDebut = $request->filled('date_debut') ? $request->query('date_debut') : null;
        $dateFin = $request->filled('date_fin') ? $request->query('date_fin') : null;
        $supplierFilter = $request->filled('supplier_id') ? $request->query('supplier_id') : null;
        $entityFilter = $request->filled('entity_id') ? $request->query('entity_id') : null;
        $gapFilter = $request->filled('ecart') ? $request->query('ecart') : null;

        $query = CirculationLine::with('request.supplier', 'entity', 'file', 'messages.attachments.file')
            ->whereIn('status', self::DECLARED_STATUSES);

        if (in_array($statusFilter, self::DECLARED_STATUSES, true)) {
            $query->where('status', $statusFilter);
        }

        // Filtre indépendant du statut : un écart (gap != 0) peut exister
        // aussi bien à justifier, qu'expliqué, non expliqué ou validé —
        // "avec écart" ne doit donc pas se limiter au seul statut
        // ECART_A_JUSTIFIER.
        if ($gapFilter === 'avec') {
            $query->where('gap', '!=', 0);
        } elseif ($gapFilter === 'sans') {
            $query->where('gap', 0);
        }

        // Lien depuis la notification « déclaration reçue » (PortalController) :
        // ne montre que la/les ligne(s) de la demande concernée, pas tout l'écran.
        if ($requestIdFilter !== null) {
            $query->where('request_id', $requestIdFilter);
        }

        if ($supplierFilter !== null) {
            $query->whereHas('request', fn ($sub) => $sub->where('supplier_id', $supplierFilter));
        }

        if ($entityFilter !== null) {
            $query->where('entity_id', $entityFilter);
        }

        // Filtre sur la période de balance (colonnes "Du"/"Au" affichées dans le
        // tableau, cf. attachPeriodRanges), pas sur la date de traitement de la
        // ligne : on ne garde que les lignes dont la période chevauche la
        // fenêtre demandée.
        if ($dateDebut !== null || $dateFin !== null) {
            $query->whereExists(function ($sub) use ($dateDebut, $dateFin) {
                $sub->selectRaw('1')
                    ->from('balance_imports')
                    ->join('requests', 'requests.period', '=', 'balance_imports.period')
                    ->whereColumn('balance_imports.entity_id', 'circularization_lines.entity_id')
                    ->whereColumn('requests.id', 'circularization_lines.request_id');

                if ($dateDebut !== null) {
                    $sub->whereDate('balance_imports.period_end', '>=', $dateDebut);
                }

                if ($dateFin !== null) {
                    $sub->whereDate('balance_imports.period_start', '<=', $dateFin);
                }
            });
        }

        return $this->attachPeriodRanges($query->orderByDesc('updated_at')->get());
    }

    /**
     * Attache à chaque ligne la période (date début/fin) de la balance dont
     * elle est issue (BalanceImport.period_start/period_end, cf.
     * Campaign::getPeriodLabelAttribute qui fait de même au niveau campagne),
     * pour l'afficher dans le tableau sans dépendre uniquement de la clé
     * technique "period" (AAAA-MM).
     *
     * @param  Collection<int, CirculationLine>  $lines
     * @return Collection<int, CirculationLine>
     */
    private function attachPeriodRanges(Collection $lines): Collection
    {
        $entityIds = $lines->pluck('entity_id')->unique();
        $periods = $lines->map(fn (CirculationLine $line) => $line->request->period)->filter()->unique();

        $ranges = BalanceImport::whereIn('entity_id', $entityIds)
            ->whereIn('period', $periods)
            ->selectRaw('entity_id, period, MIN(period_start) as period_start, MAX(period_end) as period_end')
            ->groupBy('entity_id', 'period')
            ->get()
            ->keyBy(fn ($row) => $row->entity_id.'|'.$row->period);

        $lines->each(function (CirculationLine $line) use ($ranges) {
            $range = $ranges->get($line->entity_id.'|'.$line->request->period);
            $line->period_start = $range?->period_start;
            $line->period_end = $range?->period_end;
        });

        return $lines;
    }

    public function exportPdf(Request $request, ReconciliationExportService $service): \Illuminate\Http\Response
    {
        $lines = $this->filteredLines($request);

        return $service->summaryPdf($lines)->download('rapprochement.pdf');
    }

    /**
     * Même PDF que exportPdf(), affiché dans le navigateur (en-tête
     * Content-Disposition: inline) plutôt que forcé en téléchargement.
     */
    public function previewPdf(Request $request, ReconciliationExportService $service): \Illuminate\Http\Response
    {
        $lines = $this->filteredLines($request);

        return $service->summaryPdf($lines)->stream('rapprochement.pdf');
    }

    public function exportExcel(Request $request, ReconciliationExportService $service): StreamedResponse
    {
        $lines = $this->filteredLines($request);

        $spreadsheet = $service->detailedExcel($lines);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'rapprochement.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function explain(Request $request, CirculationLine $line, ReconciliationReviewService $service, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate(['internal_note' => ['required', 'string', 'max:2000']]);

        $beforeStatus = $line->status;
        $service->markExplained($line, $validated['internal_note']);

        $auditLogger->log(
            userId: $request->user()->id,
            action: 'line.explained',
            object: $line,
            before: ['status' => $beforeStatus],
            after: ['status' => 'ECART_EXPLIQUE', 'internal_note' => $validated['internal_note']],
        );

        return back()->with('status', 'Écart marqué comme expliqué.');
    }

    public function unexplain(Request $request, CirculationLine $line, ReconciliationReviewService $service, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate(['internal_note' => ['required', 'string', 'max:2000']]);

        $beforeStatus = $line->status;
        $service->markUnexplained($line, $validated['internal_note']);

        $auditLogger->log(
            userId: $request->user()->id,
            action: 'line.unexplained',
            object: $line,
            before: ['status' => $beforeStatus],
            after: ['status' => 'ECART_NON_EXPLIQUE', 'internal_note' => $validated['internal_note']],
        );

        return back()->with('status', 'Écart marqué comme non expliqué.');
    }

    public function validateLine(Request $request, CirculationLine $line, ReconciliationReviewService $service, AuditLogger $auditLogger, CampaignClosureService $closureService): RedirectResponse
    {
        $beforeStatus = $line->status;
        $service->validate($line, $request->user());

        $auditLogger->log(
            userId: $request->user()->id,
            action: 'line.validated',
            object: $line,
            before: ['status' => $beforeStatus],
            after: ['status' => 'VALIDE'],
        );

        // Aucune action manuelle de clôture : la campagne se clôture
        // automatiquement dès que cette validation fait disparaître sa
        // dernière ligne bloquante (CampaignClosureService).
        $campaign = $line->request->campaign;

        if ($closureService->closeIfReady($campaign)) {
            $auditLogger->log(
                userId: $request->user()->id,
                action: 'campaign.closed',
                object: $campaign,
                before: ['status' => 'open'],
                after: ['status' => 'closed'],
            );
        }

        return back()->with('status', 'Ligne validée.');
    }

    public function messageCompose(CirculationLine $line): View
    {
        $line->loadMissing('request.supplier');

        return view('reconciliation.message-compose', [
            'line' => $line,
            'primaryEmail' => $line->request->supplier->contacts->firstWhere('role', 'primary')?->email,
        ]);
    }

    public function sendMessage(Request $request, CirculationLine $line, LineConversationService $service, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'to_email' => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240'],
        ]);

        $service->sendMessage(
            $line,
            author: $request->user(),
            toEmail: $validated['to_email'],
            subject: $validated['subject'],
            body: $validated['message'],
            attachments: $request->file('attachments', []),
        );

        $auditLogger->log(
            userId: $request->user()->id,
            action: 'line.message_sent',
            object: $line,
            after: ['to_email' => $validated['to_email'], 'subject' => $validated['subject']],
        );

        return redirect()
            ->route('reconciliation.index', ['request_id' => $line->request_id])
            ->with('status', 'Mail envoyé au fournisseur.');
    }

    public function downloadMessageAttachment(CirculationLineMessageAttachment $attachment): StreamedResponse
    {
        return Storage::disk('local')->download($attachment->file->storage_key, $attachment->file->original_name);
    }

    public function downloadFile(CirculationLine $line): StreamedResponse
    {
        abort_if($line->file === null, 404);

        return Storage::disk('local')->download($line->file->storage_key, $line->file->original_name);
    }

    /**
     * Même pièce jointe que downloadFile(), affichée dans le navigateur
     * (Content-Disposition: inline) plutôt que forcée en téléchargement —
     * utile pour un PDF ou une image, affiché directement dans un nouvel
     * onglet.
     */
    public function viewFile(CirculationLine $line): StreamedResponse
    {
        abort_if($line->file === null, 404);

        return Storage::disk('local')->response(
            $line->file->storage_key,
            $line->file->original_name,
            ['Content-Type' => $line->file->mime],
        );
    }
}
