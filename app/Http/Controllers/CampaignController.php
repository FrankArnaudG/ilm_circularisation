<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreviewCampaignRequest;
use App\Http\Requests\StoreCampaignRequest;
use App\Models\AuditLog;
use App\Models\BalanceImport;
use App\Models\Campaign;
use App\Models\CirculationRequest;
use App\Models\DefaultCcEmail;
use App\Models\Supplier;
use App\Services\Audit\AuditLogger;
use App\Services\Campaign\CampaignClosureService;
use App\Services\Campaign\CampaignCreationService;
use App\Services\Campaign\CampaignExportService;
use App\Services\Campaign\CampaignInvitationService;
use App\Services\Campaign\CampaignReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignController extends Controller
{
    public function index(Request $request): View
    {
        // Par défaut, seules les campagnes en cours sont affichées : une
        // fois clôturées, elles encombreraient la liste de travail
        // quotidienne. L'utilisateur peut choisir "closed" ou "all".
        $status = $request->query('status', 'open');
        $supplierId = $request->query('supplier_id');

        $query = Campaign::withCount('requests')
            ->with('requests.supplier:id,unified_name');

        if (in_array($status, ['open', 'closed'], true)) {
            $query->where('status', $status);
        }

        if ($supplierId) {
            $query->whereHas('requests', function ($q) use ($supplierId) {
                $q->where('supplier_id', $supplierId);
            });
        }

        $campaigns = $query->latest('id')->paginate(20)->withQueryString();

        // Appelé en arrière-plan (fetch) à chaque changement de filtre, sans
        // recharger toute la page : seule la liste (tableau + pagination)
        // est renvoyée.
        if ($request->ajax()) {
            return view('campaigns._results', ['campaigns' => $campaigns]);
        }

        return view('campaigns.index', [
            'campaigns' => $campaigns,
            // Référentiel complet pour le sélecteur de fournisseur (recherche
            // côté client, comme sur l'écran d'import manuel de balance).
            'suppliers' => Supplier::orderBy('unified_name')->get(['id', 'unified_name']),
            'filters' => [
                'status' => $status,
                'supplier_id' => $supplierId,
                'supplier_name' => $supplierId ? Supplier::find($supplierId)?->unified_name : null,
            ],
        ]);
    }

    public function create(CampaignCreationService $service): View
    {
        $supplierRows = $service->supplierEligibilityRows();

        // Label/fin de période « par mois » (toutes lignes confondues),
        // distincts des colonnes du tableau qui affichent désormais la
        // plage propre à chaque ligne : utilisés seulement pour le titre et
        // la date d'arrêté par défaut quand une sélection mélange plusieurs
        // lignes/fournisseurs d'un même mois.
        $periods = $supplierRows->pluck('period')->unique();

        return view('campaigns.create', [
            'supplierRows' => $supplierRows,
            'periodLabels' => $periods->mapWithKeys(fn ($period) => [$period => $service->periodLabel($period)]),
            'periodEnds' => $periods->mapWithKeys(fn ($period) => [$period => BalanceImport::where('period', $period)->max('period_end')]),
            'selectedLineId' => request('line_id'),
        ]);
    }

    public function preview(PreviewCampaignRequest $request, CampaignCreationService $service): View
    {
        $validated = $request->validated();
        $lineIds = $request->lineIds();

        $preview = $service->previewForLines($lineIds);

        // Équipe interne en copie par défaut (Référentiel uniquement) :
        // simple suggestion éditable sur cette page. Les e-mails secondaires
        // des fournisseurs ne sont jamais mélangés ici — ils sont ajoutés en
        // copie séparément à l'envoi, par fournisseur (voir
        // CampaignInvitationService).
        $defaultCcEmails = DefaultCcEmail::pluck('email')->unique()->values();

        return view('campaigns.preview', [
            'preview' => $preview,
            'lineIds' => $lineIds,
            'duplicates' => $service->duplicateLines($lineIds),
            'cutoff_date' => $validated['cutoff_date'],
            'defaultCcEmails' => $defaultCcEmails,
            // Modèle par défaut, affiché comme point de départ éditable ;
            // l'édition reste ponctuelle, voir CampaignInvitationService.
            'defaultSubject' => "Circularisation des comptes fournisseurs - Arrêté au {$this->formatDate($validated['cutoff_date'])}",
            'defaultMessage' => "Dans le cadre de nos travaux de clôture comptable arrêtés au {$this->formatDate($validated['cutoff_date'])}, nous procédons à la confirmation de nos soldes fournisseurs.\n\nMerci de bien vouloir nous communiquer le solde de notre compte tel qu'il apparaît dans vos livres, accompagné de votre relevé de compte (PDF, Excel ou CSV), via ce lien sécurisé :",
        ]);
    }

    public function store(StoreCampaignRequest $request, CampaignCreationService $service, CampaignInvitationService $invitationService, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validated();
        $lineIds = $request->lineIds();

        // Création + envoi dans une seule transaction : si l'envoi des
        // e-mails échoue (panne Resend, etc.), la campagne et ses demandes
        // ne doivent pas rester en base au statut "draft", orphelines et
        // jamais notifiées — tout est annulé, à retenter depuis zéro.
        [$result, $skipped] = DB::transaction(function () use ($request, $service, $invitationService, $auditLogger, $validated, $lineIds) {
            $result = $service->createForLines(
                lineIds: $lineIds,
                cutoffDate: Carbon::parse($validated['cutoff_date']),
                dueDate: Carbon::parse($validated['due_date']),
                // Zéro tolérance : les montants doivent correspondre exactement
                // (CLAUDE.md §7).
                toleranceCents: 0,
                toOverridesByLineId: $request->toOverridesByLineId(),
            );

            $auditLogger->log(
                userId: $request->user()->id,
                action: 'campaign.created',
                object: $result->campaign,
                after: ['period' => $result->campaign->period_label, 'status' => $result->campaign->status, 'supplier_ids' => $result->campaign->requests->pluck('supplier_id')->all()],
            );

            $skipped = $invitationService->sendForCampaign(
                $result,
                customSubject: $validated['subject'] ?? null,
                customMessage: $validated['message'] ?? null,
                ccEmails: $this->parseEmailList($validated['cc_emails'] ?? null),
            );

            $result->campaign->update(['status' => 'open']);

            return [$result, $skipped];
        });

        $sentCount = $result->campaign->requests->count() - count($skipped);
        $status = "Campagne créée : {$sentCount} invitation(s) envoyée(s).";

        if (! empty($skipped)) {
            $status .= ' '.count($skipped).' fournisseur(s) sans contact principal n\'ont pas été invités.';
        }

        return redirect()
            ->route('campaigns.show', $result->campaign)
            ->with('status', $status);
    }

    public function show(Campaign $campaign, CampaignClosureService $closureService): View
    {
        $campaign->load('requests.supplier', 'requests.lines.entity');

        // Historique des relances (date de chacune, pas seulement la dernière) :
        // une entrée d'audit par envoi, voir remind() ci-dessous.
        $reminderDatesByRequestId = AuditLog::query()
            ->where('object_type', CirculationRequest::class)
            ->whereIn('object_id', $campaign->requests->pluck('id'))
            ->where('action', 'request.reminded')
            ->orderBy('at')
            ->get()
            ->groupBy('object_id')
            ->map(fn ($logs) => $logs->pluck('at'));

        // Détail du compteur bloquant la clôture (CampaignClosureService) :
        // distingue les lignes jamais répondues des écarts déjà déclarés
        // mais pas encore justifiés, pour un message qui reflète vraiment
        // l'état de chaque fournisseur (le badge « Fournisseur déjà
        // répondu » plus bas ne doit pas sembler contredire ce compteur).
        $allLines = $campaign->requests->flatMap(fn ($r) => $r->lines);
        $awaitingResponseCount = $allLines->whereIn('status', ['NON_ENVOYE', 'ENVOYE', 'OUVERT'])->count();
        $gapToJustifyCount = $allLines->where('status', 'ECART_A_JUSTIFIER')->count();

        return view('campaigns.show', [
            'campaign' => $campaign,
            'pendingLineCount' => $campaign->status === 'open' ? $closureService->pendingLineCount($campaign) : null,
            'awaitingResponseCount' => $awaitingResponseCount,
            'gapToJustifyCount' => $gapToJustifyCount,
            'reminderDatesByRequestId' => $reminderDatesByRequestId,
        ]);
    }

    public function remindPreview(CirculationRequest $circulationRequest, CampaignReminderService $service): View
    {
        $preview = $service->previewReminder($circulationRequest);

        return view('campaigns.remind-preview', [
            'circulationRequest' => $circulationRequest,
            'primaryEmail' => $preview['primary_email'],
            'subjectSimple' => $preview['subject_simple'],
            'messageSimple' => $preview['message_simple'],
            'defaultCcEmails' => $preview['default_cc_emails'],
        ]);
    }

    public function remind(Request $request, CirculationRequest $circulationRequest, CampaignReminderService $service, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'to_email' => ['required', 'email'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            'cc_emails' => ['nullable', 'string'],
        ]);

        $service->remindNow(
            $circulationRequest,
            toEmail: $validated['to_email'],
            customSubject: $validated['subject'] ?? null,
            customMessage: $validated['message'] ?? null,
            ccEmails: $this->parseEmailList($validated['cc_emails'] ?? null),
        );

        $auditLogger->log(
            userId: $request->user()->id,
            action: 'request.reminded',
            object: $circulationRequest,
            after: ['reminder_count' => $circulationRequest->reminder_count],
        );

        return redirect()
            ->route('campaigns.show', $circulationRequest->campaign_id)
            ->with('status', 'Relance envoyée.');
    }

    public function exportPdf(Request $request, Campaign $campaign, CampaignExportService $service, AuditLogger $auditLogger)
    {
        $pdf = $service->summaryPdf($campaign);

        $auditLogger->log(
            userId: $request->user()->id,
            action: 'campaign.exported',
            object: $campaign,
            after: ['format' => 'pdf'],
        );

        return $pdf->download("circularisation_{$campaign->period}.pdf");
    }

    public function exportExcel(Request $request, Campaign $campaign, CampaignExportService $service, AuditLogger $auditLogger): StreamedResponse
    {
        $spreadsheet = $service->detailedExcel($campaign);

        $auditLogger->log(
            userId: $request->user()->id,
            action: 'campaign.exported',
            object: $campaign,
            after: ['format' => 'excel'],
        );

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, "circularisation_{$campaign->period}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function formatDate(string $isoDate): string
    {
        return Carbon::parse($isoDate)->format('d/m/Y');
    }

    /**
     * Découpe la liste de Cc saisie (virgules) en adresses distinctes,
     * nettoyées. Validation de chaque adresse déléguée à l'envoi lui-même
     * (Mail::to() échoue proprement sur une adresse invalide) : la saisie
     * reste volontairement libre ici (ajout/retrait ponctuel par l'utilisateur).
     *
     * @return array<int, string>
     */
    private function parseEmailList(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        return collect(explode(',', $raw))
            ->map(fn (string $email) => trim($email))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
