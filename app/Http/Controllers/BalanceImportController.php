<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBalanceFileImportRequest;
use App\Http\Requests\StoreManualBalanceLineRequest;
use App\Http\Requests\StoreMultiSupplierBalanceFileImportRequest;
use App\Models\AccountMapping;
use App\Models\BalanceImport;
use App\Models\BalanceLine;
use App\Models\Entity;
use App\Models\Supplier;
use App\Services\BalanceImport\BalanceFileHeaderInspector;
use App\Services\BalanceImport\BalanceImportService;
use App\Services\BalanceImport\CsvBalanceFileReader;
use App\Services\BalanceImport\ExcelBalanceFileReader;
use App\Services\BalanceImport\FrenchAmountParser;
use App\Services\BalanceImport\MultiSupplierImportPreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BalanceImportController extends Controller
{
    public function create(): View
    {
        $suppliers = Supplier::with('accountMappings.entity')->orderBy('unified_name')->get();

        return view('balance-imports.create', [
            'entities' => Entity::orderBy('name')->get(),
            'suppliers' => $suppliers,
            'supplierEntityOptions' => Supplier::entityAttachmentOptionsMap($suppliers),
            // Le mois en cours n'est pas encore clos côté comptabilité : la
            // date de fin par défaut proposée est donc le dernier mois
            // complet, mais la date de début par défaut couvre depuis le
            // début de l'année civile en cours (décision produit). L'intervalle
            // reste libre (l'utilisateur peut choisir toute autre date de
            // début/fin, jour par jour).
            'defaultPeriodStart' => now()->startOfYear()->format('d/m/Y'),
            'defaultPeriodEnd' => now()->subMonthNoOverflow()->endOfMonth()->format('d/m/Y'),
        ]);
    }

    public function storeManual(StoreManualBalanceLineRequest $request, BalanceImportService $service): RedirectResponse
    {
        $supplier = Supplier::findOrFail($request->validated('supplier_id'));

        $mappings = AccountMapping::where('supplier_id', $supplier->id)->with('entity')->get();

        if ($mappings->isEmpty()) {
            return back()->withErrors([
                'supplier_id' => "Ce fournisseur n'est rattaché à aucune société. Rattache-le d'abord depuis le Référentiel.",
            ])->withInput();
        }

        if ($mappings->count() === 1) {
            $mapping = $mappings->first();
        } else {
            $entityId = $request->validated('entity_id');

            if (! $entityId) {
                return back()->withErrors([
                    'entity_id' => 'Ce fournisseur est rattaché à plusieurs sociétés : choisis laquelle.',
                ])->withInput();
            }

            $mapping = $mappings->firstWhere('entity_id', (int) $entityId);

            if ($mapping === null) {
                return back()->withErrors([
                    'entity_id' => "Ce fournisseur n'est pas rattaché à cette société.",
                ])->withInput();
            }
        }

        $raw = str_replace(' ', '', $request->validated('signed_balance'));
        $isNegative = str_starts_with($raw, '-');
        $absoluteAmount = ltrim($raw, '-');

        if (! str_contains($absoluteAmount, ',')) {
            $absoluteAmount .= ',00';
        }

        $row = [
            'account_code' => $mapping->account_code,
            'label' => $mapping->account_label ?: $supplier->unified_name,
            'debit_current' => $isNegative ? $absoluteAmount : '0,00',
            'credit_current' => $isNegative ? '0,00' : $absoluteAmount,
            'debit_previous' => '0,00',
            'credit_previous' => '0,00',
        ];

        $periodStart = Carbon::createFromFormat('d/m/Y', $request->validated('period_start'));
        $periodEnd = Carbon::createFromFormat('d/m/Y', $request->validated('period_end'));

        $import = $service->import(
            entity: $mapping->entity,
            period: $periodEnd->format('Y-m'),
            user: $request->user(),
            filename: 'Saisie manuelle',
            rows: [$row],
            periodStart: $periodStart->format('Y-m-d'),
            periodEnd: $periodEnd->format('Y-m-d'),
            applyPennylaneClassifier: false,
        );

        return redirect()
            ->route('balances.create')
            ->with('status', "Balance créée pour le fournisseur {$supplier->unified_name}.")
            // Ligne précise créée, pour présélectionner UNIQUEMENT celle-ci
            // sur l'écran de création de campagne — jamais tout le
            // fournisseur ni toute la période.
            ->with('created_line_id', $import->lines->first()->id);
    }

    /**
     * Dépôt d'un fichier CSV/Excel de balance auxiliaire (CLAUDE.md §5,
     * étape 1) : mappage de colonnes fixe pour cette première version (pas
     * d'assistant de mappage mémorisé), format déjà connu de l'export
     * comptable — Compte;Libellé;Débiteur;Créditeur;Débiteur N-1;Créditeur
     * N-1 (voir CsvBalanceFileReader/ExcelBalanceFileReader). Les lignes de
     * total/sous-total sont filtrées (contrairement à la saisie manuelle,
     * voir BalanceImportService::import).
     */
    public function storeFile(StoreBalanceFileImportRequest $request, BalanceImportService $service): RedirectResponse
    {
        $entity = Entity::findOrFail($request->validated('entity_id'));

        $periodStart = Carbon::createFromFormat('d/m/Y', $request->validated('period_start'));
        $periodEnd = Carbon::createFromFormat('d/m/Y', $request->validated('period_end'));

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        $columnMapping = [
            'account_code' => 0,
            'label' => 1,
            'debit_current' => 2,
            'credit_current' => 3,
            'debit_previous' => 4,
            'credit_previous' => 5,
        ];

        $rows = in_array($extension, ['xlsx', 'xls'], true)
            ? ExcelBalanceFileReader::read($file->getRealPath(), $columnMapping)
            : CsvBalanceFileReader::read($file->getRealPath(), $columnMapping);

        $import = $service->import(
            entity: $entity,
            period: $periodEnd->format('Y-m'),
            user: $request->user(),
            filename: $file->getClientOriginalName(),
            rows: $rows,
            periodStart: $periodStart->format('Y-m-d'),
            periodEnd: $periodEnd->format('Y-m-d'),
        );

        return redirect()
            ->route('balances.create')
            ->with('status', "Balance importée pour {$entity->name} : {$import->lines->count()} ligne(s).");
    }

    /**
     * Aperçu bloquant de l'import multi-fournisseurs (CLAUDE.md — rapprochement
     * par SIRET) : rien n'est persisté ici. Le fichier est relu (colonne SIRET
     * détectée par en-tête, optionnelle), chaque ligne résolue (SIRET puis
     * AccountMapping existant en repli), et le résultat stocké en session le
     * temps que l'utilisateur crée/choisisse/retire un fournisseur par ligne
     * non résolue avant de confirmer (voir confirmMultiSupplierFile).
     */
    public function previewMultiSupplierFile(StoreMultiSupplierBalanceFileImportRequest $request): View
    {
        $entity = Entity::findOrFail($request->validated('entity_id'));

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        $columnMapping = [
            'account_code' => 0,
            'label' => 1,
            'debit_current' => 2,
            'credit_current' => 3,
            'debit_previous' => 4,
            'credit_previous' => 5,
        ];

        $siretIndex = BalanceFileHeaderInspector::findColumnIndex($path, $extension, 'SIRET');

        if ($siretIndex !== null) {
            $columnMapping['siret'] = $siretIndex;
        }

        $rawRows = in_array($extension, ['xlsx', 'xls'], true)
            ? ExcelBalanceFileReader::read($path, $columnMapping)
            : CsvBalanceFileReader::read($path, $columnMapping);

        $rows = MultiSupplierImportPreview::buildRows($entity, $rawRows);

        $token = (string) Str::uuid();

        session([
            "balance_preview.{$token}" => [
                'entity_id' => $entity->id,
                'period_start' => $request->validated('period_start'),
                'period_end' => $request->validated('period_end'),
                'filename' => $file->getClientOriginalName(),
                'rows' => $rows,
            ],
        ]);

        return view('balance-imports.preview', [
            'token' => $token,
            'entity' => $entity,
            'rows' => $rows,
            'suppliers' => Supplier::orderBy('unified_name')->get(['id', 'unified_name']),
        ]);
    }

    /**
     * Confirme (ou refuse) l'import multi-fournisseurs : chaque ligne non
     * retirée doit avoir un fournisseur résolu, sinon on revient à l'aperçu
     * avec une erreur — jamais de ligne non rattachée enregistrée en
     * silence, contrairement à l'import classique (storeFile).
     */
    public function confirmMultiSupplierFile(Request $request, BalanceImportService $service): RedirectResponse
    {
        $token = $request->string('token')->toString();
        $data = session("balance_preview.{$token}");

        if ($data === null) {
            return redirect()
                ->route('balances.create')
                ->withErrors(['token' => "L'aperçu a expiré, merci de réimporter le fichier."]);
        }

        $resolutions = $request->input('resolutions', []);
        $rows = [];
        $supplierIdOverrides = [];

        foreach ($data['rows'] as $index => $row) {
            $resolution = $resolutions[$index] ?? [];
            $excluded = filter_var($resolution['excluded'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($excluded) {
                continue;
            }

            $supplierId = $resolution['supplier_id'] ?? null;

            if (! $supplierId || ! Supplier::where('id', $supplierId)->exists()) {
                return redirect()
                    ->route('balances.create')
                    ->withErrors(['resolutions' => "La ligne « {$row['label']} » n'est rattachée à aucun fournisseur : crée-le, choisis-en un existant, ou retire la ligne."]);
            }

            $rows[] = [
                'account_code' => $row['account_code'],
                'label' => $row['label'],
                'debit_current' => $row['debit_current'],
                'credit_current' => $row['credit_current'],
                'debit_previous' => $row['debit_previous'],
                'credit_previous' => $row['credit_previous'],
            ];

            if ($row['account_code'] !== '') {
                $supplierIdOverrides[$row['account_code']] = (int) $supplierId;
            }
        }

        $entity = Entity::findOrFail($data['entity_id']);
        $periodStart = Carbon::createFromFormat('d/m/Y', $data['period_start']);
        $periodEnd = Carbon::createFromFormat('d/m/Y', $data['period_end']);

        $import = $service->import(
            entity: $entity,
            period: $periodEnd->format('Y-m'),
            user: $request->user(),
            filename: $data['filename'],
            rows: $rows,
            periodStart: $periodStart->format('Y-m-d'),
            periodEnd: $periodEnd->format('Y-m-d'),
            supplierIdOverrides: $supplierIdOverrides,
        );

        session()->forget("balance_preview.{$token}");

        return redirect()
            ->route('balances.create')
            ->with('status', "Balance importée pour {$entity->name} : {$import->lines->count()} ligne(s).");
    }

    /**
     * Modifie le montant d'une ligne de balance précise, depuis le tableau
     * « Périodes importées » de l'écran de création de campagne.
     */
    public function updateLine(BalanceLine $balanceLine, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'signed_balance' => ['required', 'regex:/^-?[\d\s]+(,\d{2})?$/'],
        ], [
            'signed_balance.regex' => 'Le montant doit être au format français, ex. 1 200,50 ou -350,00.',
        ]);

        $raw = str_replace(' ', '', $validated['signed_balance']);

        if (! str_contains($raw, ',')) {
            $raw .= ',00';
        }

        $balanceLine->update(['signed_balance' => FrenchAmountParser::parseToCents($raw)]);

        return back()->with('status', 'Ligne de balance mise à jour.');
    }

    /**
     * Supprime une ligne de balance précise, depuis le tableau « Périodes
     * importées » de l'écran de création de campagne.
     */
    public function destroyLine(BalanceLine $balanceLine): RedirectResponse
    {
        $balanceLine->delete();

        return back()->with('status', 'Ligne de balance supprimée.');
    }

    /**
     * Modifie l'intervalle de dates (period_start/period_end) d'un import,
     * depuis le tableau « Périodes importées » de l'écran de création de
     * campagne. La saisie manuelle crée un import par ligne : modifier la
     * période de l'import revient donc, en pratique, à modifier la période
     * de « cette » ligne de balance.
     */
    public function updatePeriod(BalanceImport $balanceImport, Request $request): RedirectResponse
    {
        // Pas de règle « after_or_equal:period_start » générique : elle
        // réinterpréterait "01/11/2026" en mois/jour à l'américaine (cf.
        // StoreManualBalanceLineRequest). La comparaison se fait donc après
        // coup, sur les deux dates déjà parsées au format jj/mm/aaaa.
        $validated = $request->validate([
            'period_start' => ['required', 'date_format:d/m/Y'],
            'period_end' => ['required', 'date_format:d/m/Y'],
        ], [
            'period_start.date_format' => 'La date de début doit être au format jj/mm/aaaa.',
            'period_end.date_format' => 'La date de fin doit être au format jj/mm/aaaa.',
        ]);

        $periodStart = Carbon::createFromFormat('d/m/Y', $validated['period_start']);
        $periodEnd = Carbon::createFromFormat('d/m/Y', $validated['period_end']);

        if ($periodEnd->lt($periodStart)) {
            return back()->withErrors([
                'period_end' => 'La date de fin doit être postérieure ou égale à la date de début.',
            ])->withInput();
        }

        $balanceImport->update([
            'period_start' => $periodStart->format('Y-m-d'),
            'period_end' => $periodEnd->format('Y-m-d'),
            'period' => $periodEnd->format('Y-m'),
        ]);

        return back()->with('status', 'Période de la ligne de balance mise à jour.');
    }
}
