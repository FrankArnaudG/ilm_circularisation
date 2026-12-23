<?php

namespace App\Http\Controllers;

use App\Mail\SupplierDeclarationReceivedMail;
use App\Models\CirculationRequest;
use App\Services\Audit\AuditLogger;
use App\Services\Campaign\TokenGenerator;
use App\Services\Portal\PortalDeclarationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Portail public fournisseur (CLAUDE.md §5, étape 4) : accessible sans
 * connexion via un lien à usage unique. Le solde comptable interne n'est
 * jamais affiché ici (voir mémoire feedback_circularization_no_balance_disclosure) :
 * le fournisseur déclare son propre solde, que nous comparons ensuite au nôtre.
 */
class PortalController extends Controller
{
    /**
     * Statuts avant toute déclaration du fournisseur (CampaignReminderService
     * utilise la même liste) : une fois une ligne sortie de cette liste, sa
     * déclaration est définitive et ne peut plus être resoumise via le portail.
     */
    private const PENDING_LINE_STATUSES = ['NON_ENVOYE', 'ENVOYE', 'OUVERT'];

    public function show(string $token): View|Response
    {
        $circulationRequest = $this->findByToken($token);

        if ($circulationRequest === null) {
            return response()->view('portal.invalid', [], 404);
        }

        if ($circulationRequest->expires_at->isPast()) {
            return response()->view('portal.expired');
        }

        if (! $this->hasPendingLines($circulationRequest)) {
            return response()->view('portal.already-declared');
        }

        $circulationRequest->lines()->where('status', 'ENVOYE')->update(['status' => 'OUVERT']);

        return view('portal.show', [
            'token' => $token,
            'circulationRequest' => $circulationRequest->load('supplier', 'lines.entity'),
        ]);
    }

    public function store(Request $httpRequest, string $token): View|RedirectResponse|Response
    {
        $circulationRequest = $this->findByToken($token);

        if ($circulationRequest === null) {
            return response()->view('portal.invalid', [], 404);
        }

        if ($circulationRequest->expires_at->isPast()) {
            return response()->view('portal.expired');
        }

        if (! $this->hasPendingLines($circulationRequest)) {
            return response()->view('portal.already-declared');
        }

        $validLineIds = $circulationRequest->lines->pluck('id')->all();

        $validated = $httpRequest->validate([
            'declarations' => ['required', 'array'],
            'declarations.*.direction' => ['required', Rule::in(['NOUS_DEVONS', 'IL_NOUS_DOIT', 'NUL'])],
            'declarations.*.amount' => ['required', 'regex:/^\d+(,\d{2})?$/'],
            'declarations.*.file' => ['required', 'file', 'max:10240'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ], [
            'declarations.*.direction.required' => 'Merci d\'indiquer le sens du solde pour chaque entité.',
            'declarations.*.amount.regex' => 'Le montant doit être au format décimal français (ex. 1234,56).',
            'declarations.*.file.required' => 'Merci de joindre votre relevé de compte ou grand-livre (pièce justificative obligatoire).',
            'declarations.*.file.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
        ]);

        $declarationsByLineId = array_filter(
            $validated['declarations'],
            fn ($lineId) => in_array((int) $lineId, $validLineIds, true),
            ARRAY_FILTER_USE_KEY,
        );

        app(PortalDeclarationService::class)->submit(
            $circulationRequest,
            $declarationsByLineId,
            $validated['comment'] ?? null,
        );

        $auditLogger = app(AuditLogger::class);

        foreach ($circulationRequest->lines()->whereIn('id', array_keys($declarationsByLineId))->get() as $line) {
            $auditLogger->log(
                userId: null,
                action: 'line.declared',
                object: $line,
                after: ['declared_direction' => $line->declared_direction, 'status' => $line->status],
            );
        }

        // Notification interne (provisoire : une seule adresse fixe, voir
        // config/mail.php) : le lien pointe vers l'écran de rapprochement,
        // filtré sur cette seule demande, derrière l'authentification
        // (routes/web.php) — jamais accessible sans login. La déclaration du
        // fournisseur est déjà enregistrée à ce stade (ligne 93) : un souci
        // sur cette notification (config manquante, panne d'envoi) ne doit
        // jamais faire planter la confirmation d'un fournisseur externe non
        // connecté, qui a déjà rempli sa part.
        try {
            Mail::to(config('mail.internal_notification_email'))->send(new SupplierDeclarationReceivedMail(
                supplierName: $circulationRequest->supplier->unified_name,
                campaignUrl: route('reconciliation.index', ['request_id' => $circulationRequest->id]),
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return view('portal.thanks');
    }

    private function hasPendingLines(CirculationRequest $circulationRequest): bool
    {
        return $circulationRequest->lines->contains(
            fn ($line) => in_array($line->status, self::PENDING_LINE_STATUSES, true)
        );
    }

    private function findByToken(string $token): ?CirculationRequest
    {
        return CirculationRequest::with('campaign')
            ->where('token_hash', TokenGenerator::hash($token))
            ->first();
    }
}
