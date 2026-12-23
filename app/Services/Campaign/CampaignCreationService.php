<?php

namespace App\Services\Campaign;

use App\Models\BalanceImport;
use App\Models\BalanceLine;
use App\Models\Campaign;
use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Models\Entity;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Création de campagne (CLAUDE.md §5, étape 2) : snapshot figé des soldes
 * comptables, regroupement par fournisseur (1 à 3 entités par demande),
 * génération d'un token unique par fournisseur et par période.
 *
 * Le snapshot est une exigence d'audit (CLAUDE.md §4.1) : une réimportation
 * de balance ultérieure ne doit jamais modifier une campagne déjà créée —
 * c'est pourquoi le solde est copié dans `circularization_lines`, pas
 * référencé en direct depuis `balance_lines`.
 */
class CampaignCreationService
{
    /**
     * @param  ?array<int, int>  $supplierIds  Limite la campagne à ces fournisseurs (lancement unitaire ou lot
     *                                          sélectionné) ; null = tous les fournisseurs éligibles de la période
     *                                          (comportement historique, encore utile pour certains tests).
     */
    public function create(string $period, Carbon $cutoffDate, Carbon $dueDate, int $toleranceCents, ?array $supplierIds = null): CampaignCreationResult
    {
        return DB::transaction(function () use ($period, $cutoffDate, $dueDate, $toleranceCents, $supplierIds) {
            $campaign = Campaign::create([
                'period' => $period,
                'cutoff_date' => $cutoffDate,
                'due_date' => $dueDate,
                'tolerance_cents' => $toleranceCents,
                'status' => 'draft',
            ]);

            $balancesBySupplier = $this->collectSignificantBalancesBySupplier($period, $supplierIds);

            $plainTokensByRequestId = [];

            foreach ($balancesBySupplier as $supplierId => $entityBalances) {
                $token = TokenGenerator::generate();

                $request = CirculationRequest::create([
                    'campaign_id' => $campaign->id,
                    'supplier_id' => $supplierId,
                    'period' => $period,
                    'token_hash' => $token->hash,
                    'expires_at' => $dueDate,
                ]);

                foreach ($entityBalances as $entityId => $signedBalanceCents) {
                    $request->lines()->create([
                        'entity_id' => $entityId,
                        'book_balance_snapshot' => $signedBalanceCents,
                        'status' => 'NON_ENVOYE',
                    ]);
                }

                $plainTokensByRequestId[$request->id] = $token->plain;
            }

            return new CampaignCreationResult(
                campaign: $campaign->load('requests.lines'),
                plainTokensByRequestId: $plainTokensByRequestId,
            );
        });
    }

    /**
     * Comme create(), mais pour un ensemble de lignes de balance choisies
     * explicitement une à une (cases cochées sur l'écran de création) :
     * jamais d'ajout automatique d'une autre entité du même fournisseur
     * (contrairement à collectSignificantBalancesBySupplier, qui balaie
     * tout ce qui existe pour le fournisseur/période), et jamais d'addition
     * entre lignes — chaque ligne choisie garde son solde exact, tel quel.
     * Les lignes d'un même fournisseur pour une même période sont réunies
     * sous une seule demande (un seul lien/jeton), mais chacune reste une
     * ligne distincte, jamais sommée avec une autre.
     * `campaigns.period` reste une colonne NOT NULL (doctrine/dbal absent,
     * on ne peut pas la rendre nullable) : elle garde la période partagée
     * quand toutes les lignes n'en couvrent qu'une seule (cas le plus
     * courant), sinon reçoit la plus récente à titre représentatif — la
     * source de vérité par fournisseur est toujours `requests.period`.
     *
     * @param  array<int, int>  $lineIds
     * @param  array<int, string>  $toOverridesByLineId  Adresse « À » ponctuelle saisie ligne par ligne sur l'écran de
     *                                                     prévisualisation (balance_line_id => e-mail) ; jamais une
     *                                                     seule adresse appliquée à tout le lot.
     */
    public function createForLines(array $lineIds, Carbon $cutoffDate, Carbon $dueDate, int $toleranceCents, array $toOverridesByLineId = []): CampaignCreationResult
    {
        return DB::transaction(function () use ($lineIds, $cutoffDate, $dueDate, $toleranceCents, $toOverridesByLineId) {
            $lines = $this->resolveLines($lineIds);

            $periods = $lines->map(fn (BalanceLine $line) => $line->import->period)->unique()->sort()->values();

            $campaign = Campaign::create([
                'period' => $periods->last(),
                'cutoff_date' => $cutoffDate,
                'due_date' => $dueDate,
                'tolerance_cents' => $toleranceCents,
                'status' => 'draft',
            ]);

            $plainTokensByRequestId = [];
            $toOverridesByRequestId = [];

            $linesByPeriodAndSupplier = $lines->groupBy(
                fn (BalanceLine $line) => $line->import->period.'|'.$line->supplier_id
            );

            foreach ($linesByPeriodAndSupplier as $groupedLines) {
                $period = $groupedLines->first()->import->period;
                $supplierId = $groupedLines->first()->supplier_id;

                // Deux (ou plus) lignes sélectionnées peuvent viser la même
                // entité pour ce fournisseur/période (doublon d'import) : la
                // contrainte unique (request_id, entity_id) interdit de les
                // mettre dans une seule demande, et on ne les fusionne ni ne
                // les additionne jamais. Chacune reçoit donc sa propre
                // demande (son propre lien), par "créneau" — les entités non
                // dupliquées restent, elles, réunies dans la demande du
                // premier créneau, comme d'habitude.
                $linesByEntity = $groupedLines->groupBy(fn (BalanceLine $line) => $line->import->entity_id);
                $slotCount = $linesByEntity->map->count()->max();

                for ($slot = 0; $slot < $slotCount; $slot++) {
                    $slotLines = $linesByEntity
                        ->map(fn (Collection $entityLines) => $entityLines->get($slot))
                        ->filter();

                    if ($slotLines->isEmpty()) {
                        continue;
                    }

                    $token = TokenGenerator::generate();

                    $request = CirculationRequest::create([
                        'campaign_id' => $campaign->id,
                        'supplier_id' => $supplierId,
                        'period' => $period,
                        'token_hash' => $token->hash,
                        'expires_at' => $dueDate,
                    ]);

                    foreach ($slotLines as $line) {
                        $request->lines()->create([
                            'entity_id' => $line->import->entity_id,
                            'book_balance_snapshot' => $line->signed_balance,
                            'status' => 'NON_ENVOYE',
                        ]);
                    }

                    // Une demande regroupe parfois plusieurs lignes (entités
                    // distinctes d'un même fournisseur) : on retient l'adresse
                    // ponctuelle de la première ligne du créneau qui en porte
                    // une, les lignes de ce créneau partageant de toute façon
                    // un seul e-mail à l'envoi.
                    $overrideEmail = $slotLines
                        ->map(fn (BalanceLine $line) => $toOverridesByLineId[$line->id] ?? null)
                        ->filter()
                        ->first();

                    if ($overrideEmail !== null) {
                        $toOverridesByRequestId[$request->id] = $overrideEmail;
                    }

                    $plainTokensByRequestId[$request->id] = $token->plain;
                }
            }

            return new CampaignCreationResult(
                campaign: $campaign->load('requests.lines'),
                plainTokensByRequestId: $plainTokensByRequestId,
                toOverridesByRequestId: $toOverridesByRequestId,
            );
        });
    }

    /**
     * Prévisualisation sans persistance (CLAUDE.md §5, étape 2) : qui serait
     * sollicité, pour quelles entités, avec alerte si le fournisseur n'a
     * aucun contact e-mail enregistré.
     *
     * @param  ?array<int, int>  $supplierIds  Limite la prévisualisation à ces fournisseurs ; null = tous les éligibles.
     * @return Collection<int, array{supplier: Supplier, entities: array<int, Entity>, total_cents: int, has_contact: bool, primary_email: ?string}>
     */
    public function preview(string $period, ?array $supplierIds = null): Collection
    {
        $balancesBySupplier = $this->collectSignificantBalancesBySupplier($period, $supplierIds);

        $suppliers = Supplier::with('contacts')
            ->whereIn('id', array_keys($balancesBySupplier))
            ->get()
            ->keyBy('id');

        $entities = Entity::whereIn('id', collect($balancesBySupplier)->flatMap(fn (array $entityBalances) => array_keys($entityBalances))->unique())
            ->get()
            ->keyBy('id');

        return collect($balancesBySupplier)->map(function (array $entityBalances, int $supplierId) use ($suppliers, $entities) {
            $supplier = $suppliers->get($supplierId);

            return [
                'supplier' => $supplier,
                'entities' => array_values($entities->only(array_keys($entityBalances))->all()),
                'total_cents' => array_sum($entityBalances),
                'has_contact' => $supplier->contacts->isNotEmpty(),
                // Affiché tel qu'il sera réellement utilisé à l'envoi (À =
                // contact principal) — voir CampaignInvitationService.
                'primary_email' => $supplier->contacts->firstWhere('role', 'primary')?->email,
            ];
        })->values();
    }

    /**
     * Comme preview(), mais pour les lignes de balance choisies
     * explicitement une à une : une ligne du résultat par ligne de balance
     * sélectionnée, jamais regroupée ni sommée avec une autre entité du
     * même fournisseur — chaque solde reste celui de SA ligne.
     *
     * @param  array<int, int>  $lineIds
     * @return Collection<int, array{line_id: int, supplier: Supplier, period: string, period_label: string, entity: Entity, amount_cents: int, has_contact: bool, primary_email: ?string}>
     */
    public function previewForLines(array $lineIds): Collection
    {
        $lines = $this->resolveLines($lineIds);

        $suppliers = Supplier::with('contacts')
            ->whereIn('id', $lines->pluck('supplier_id')->unique())
            ->get()
            ->keyBy('id');

        return $lines->map(function (BalanceLine $line) use ($suppliers) {
            $supplier = $suppliers->get($line->supplier_id);

            return [
                // Permet d'éditer l'adresse « À » ligne par ligne sur l'écran
                // de prévisualisation (to_overrides[line_id]) : jamais une
                // seule adresse globale appliquée à tout le lot.
                'line_id' => $line->id,
                'supplier' => $supplier,
                'period' => $line->import->period,
                'period_label' => $this->periodLabel($line->import->period),
                'entity' => $line->import->entity,
                'amount_cents' => $line->signed_balance,
                'has_contact' => $supplier->contacts->isNotEmpty(),
                // Affiché tel qu'il sera réellement utilisé à l'envoi (À =
                // contact principal) — voir CampaignInvitationService.
                'primary_email' => $supplier->contacts->firstWhere('role', 'primary')?->email,
            ];
        })->values();
    }

    /**
     * Couples (période, fournisseur) de la sélection déjà rattachés à une
     * campagne existante : affiché en avertissement sur l'écran de
     * validation (pas un blocage — une relance volontaire reste possible si
     * l'utilisateur confirme quand même).
     *
     * @param  array<int, int>  $lineIds
     * @return Collection<int, array{period: string, period_label: string, supplier_id: int, supplier_name: string}>
     */
    public function duplicateLines(array $lineIds): Collection
    {
        $lines = $this->resolveLines($lineIds);

        $periods = $lines->map(fn (BalanceLine $line) => $line->import->period)->unique()->values()->all();

        $existingKeys = CirculationRequest::whereIn('period', $periods)
            ->get()
            ->map(fn (CirculationRequest $request) => $request->period.'|'.$request->supplier_id)
            ->unique();

        $duplicateKeys = $lines
            ->map(fn (BalanceLine $line) => $line->import->period.'|'.$line->supplier_id)
            ->unique()
            ->filter(fn (string $key) => $existingKeys->contains($key));

        if ($duplicateKeys->isEmpty()) {
            return collect();
        }

        $supplierIds = $duplicateKeys->map(fn (string $key) => (int) explode('|', $key)[1])->unique();
        $suppliers = Supplier::whereIn('id', $supplierIds)->get()->keyBy('id');

        return $duplicateKeys->map(function (string $key) use ($suppliers) {
            [$period, $supplierId] = explode('|', $key);
            $supplierId = (int) $supplierId;

            return [
                'period' => $period,
                'period_label' => $this->periodLabel($period),
                'supplier_id' => $supplierId,
                'supplier_name' => $suppliers->get($supplierId)?->unified_name ?? '—',
            ];
        })->values();
    }

    /**
     * Liste toutes les périodes déjà importées, avec leur éligibilité à la
     * création d'une campagne : au moins un fournisseur à solde significatif
     * affecté, et pas déjà de campagne pour cette période.
     *
     * @return Collection<int, array{period: string, supplier_count: int, supplier_names: array<int, string>, total_cents: int, campaign: ?Campaign}>
     */
    public function eligibilitySummary(): Collection
    {
        $periods = BalanceImport::select('period')->distinct()->orderByDesc('period')->pluck('period');

        $campaignsByPeriod = Campaign::whereIn('period', $periods)->get()->keyBy('period');

        return $periods->map(function (string $period) use ($campaignsByPeriod) {
            $balancesBySupplier = $this->collectSignificantBalancesBySupplier($period);

            $supplierNames = Supplier::whereIn('id', array_keys($balancesBySupplier))
                ->orderBy('unified_name')
                ->pluck('unified_name')
                ->all();

            return [
                'period' => $period,
                'supplier_count' => count($balancesBySupplier),
                'supplier_names' => $supplierNames,
                'total_cents' => array_sum(array_map('array_sum', $balancesBySupplier)),
                'campaign' => $campaignsByPeriod->get($period),
            ];
        })->values();
    }

    /**
     * Même éligibilité que eligibilitySummary(), mais une ligne par ligne de
     * balance (et non agrégée par période ni par fournisseur) : chaque
     * création/import garde sa propre ligne à l'écran, même si une autre
     * ligne existe déjà pour le même fournisseur/entité/période — rien
     * n'est jamais fusionné ni masqué, l'utilisateur gère lui-même les
     * doublons via « Modifier / supprimer ».
     *
     * @return Collection<int, array{period: string, supplier_id: ?int, supplier_name: ?string, entity_names: array<int, string>, total_cents: int, campaign: ?Campaign}>
     */
    public function supplierEligibilityRows(): Collection
    {
        // Classement par date d'import (la plus récente d'abord), pas par le
        // mois de la période : deux imports pour des mois différents peuvent
        // être effectués le même jour, et un import tardif pour un mois
        // ancien doit quand même remonter en tête de liste.
        $periods = BalanceImport::select('period')
            ->selectRaw('MAX(imported_at) as latest_imported_at')
            ->groupBy('period')
            ->orderByDesc('latest_imported_at')
            ->pluck('period');

        // Une campagne peut désormais ne couvrir qu'une partie des
        // fournisseurs éligibles d'une période (lancement unitaire ou lot
        // sélectionné), voire mélanger plusieurs périodes (chaque demande
        // garde la sienne, voir createForSelections()) : l'appartenance à
        // une campagne se vérifie donc par couple (période de LA DEMANDE,
        // fournisseur), jamais par la période de la campagne elle-même.
        $campaignByPeriodAndSupplier = CirculationRequest::whereIn('period', $periods)
            ->with('campaign')->get()
            ->mapWithKeys(fn (CirculationRequest $request) => [
                $request->period.'|'.$request->supplier_id => $request->campaign,
            ]);

        // Une ligne de balance déjà envoyée (campagne lancée ET mail parti,
        // statut autre que NON_ENVOYE) ne doit plus apparaître ici : cet
        // écran ne liste que ce qui reste à lancer. Une ligne restée
        // NON_ENVOYE (fournisseur sans contact, envoi sauté) reste affichée,
        // puisque rien n'a réellement été envoyé pour elle.
        $sentLineKeys = CirculationLine::query()
            ->join('requests', 'circularization_lines.request_id', '=', 'requests.id')
            ->whereIn('requests.period', $periods)
            ->where('circularization_lines.status', '!=', 'NON_ENVOYE')
            ->get([
                'requests.period',
                'requests.supplier_id',
                'circularization_lines.entity_id',
                'circularization_lines.book_balance_snapshot',
            ])
            ->map(fn ($row) => $row->period.'|'.$row->supplier_id.'|'.$row->entity_id.'|'.$row->book_balance_snapshot)
            ->unique();

        $rows = collect();

        foreach ($periods as $period) {
            $linesBySupplier = $this->detailedLinesBySupplier($period);
            $periodLabel = $this->periodLabel($period);
            $periodEnd = BalanceImport::where('period', $period)->max('period_end');

            if (empty($linesBySupplier)) {
                $rows->push([
                    'period' => $period,
                    'period_label' => $periodLabel,
                    'period_end' => $periodEnd,
                    'line_id' => null,
                    'supplier_id' => null,
                    'supplier_name' => null,
                    'entity_names' => [],
                    'total_cents' => 0,
                    'campaign' => null,
                    'latest_imported_at' => null,
                    'lines' => [],
                ]);

                continue;
            }

            $suppliers = Supplier::whereIn('id', array_keys($linesBySupplier))->get()->keyBy('id');

            foreach ($linesBySupplier as $supplierId => $lines) {
                $campaign = $campaignByPeriodAndSupplier->get($period.'|'.$supplierId);

                // Une ligne du tableau par ligne de balance : la plage
                // affichée et le montant sont ceux de CETTE ligne précise,
                // jamais un agrégat avec d'autres lignes du même
                // fournisseur/entité/mois.
                foreach ($lines as $line) {
                    $sentKey = $period.'|'.$supplierId.'|'.$line['entity_id'].'|'.$line['signed_balance'];

                    if ($sentLineKeys->contains($sentKey)) {
                        continue;
                    }

                    $rows->push([
                        'period' => $period,
                        'period_label' => $line['period_start'].' – '.$line['period_end'],
                        'period_end' => $line['period_end'] !== '' ? Carbon::createFromFormat('d/m/Y', $line['period_end'])->format('Y-m-d') : $periodEnd,
                        // Sélection toujours par ligne précise : jamais
                        // (période, fournisseur) seuls, qui laisserait le
                        // calcul de la campagne rebalayer toutes les lignes
                        // du fournisseur et en inclure une non choisie.
                        'line_id' => $line['id'],
                        'supplier_id' => $supplierId,
                        'supplier_name' => $suppliers->get($supplierId)?->unified_name,
                        'entity_names' => [$line['entity_name']],
                        'total_cents' => $line['signed_balance'],
                        'campaign' => $campaign,
                        'latest_imported_at' => $line['imported_at'],
                        // Le détail « Modifier / supprimer » reste groupé par
                        // fournisseur+période (toutes ses lignes, doublons
                        // compris), pour une édition/suppression groupée.
                        'lines' => $lines,
                    ]);
                }
            }
        }

        // L'ordre de $periods (par date d'import décroissante) fait foi, et au
        // sein d'une même période chaque ligne est classée par sa propre
        // date d'import la plus récente : une ligne qui vient d'être
        // importée/saisie doit remonter en tête de son groupe de période, pas
        // être reléguée en bas par ordre alphabétique.
        $periodOrder = $periods->values()->flip();

        return $rows->sort(function (array $a, array $b) use ($periodOrder) {
            $periodCompare = $periodOrder[$a['period']] <=> $periodOrder[$b['period']];

            if ($periodCompare !== 0) {
                return $periodCompare;
            }

            $importedAtCompare = ($b['latest_imported_at'] ?? '') <=> ($a['latest_imported_at'] ?? '');

            return $importedAtCompare !== 0 ? $importedAtCompare : strcmp($a['supplier_name'] ?? '~~~', $b['supplier_name'] ?? '~~~');
        })->values();
    }

    /**
     * @param  ?array<int, int>  $supplierIds  Ne garder que ces fournisseurs ; null = tous.
     * @return array<int, array<int, int>> supplier_id => [entity_id => signed_balance_cents]
     */
    private function collectSignificantBalancesBySupplier(string $period, ?array $supplierIds = null): array
    {
        // Les ids soumis par un formulaire HTTP arrivent en chaînes
        // ("supplier_ids[]") : on normalise en entiers pour que la
        // comparaison stricte ci-dessous reste fiable.
        $supplierIds = $supplierIds !== null ? array_map('intval', $supplierIds) : null;

        $imports = BalanceImport::where('period', $period)->with('lines')->get();

        $balancesBySupplier = [];

        foreach ($imports as $import) {
            foreach ($import->lines as $line) {
                if ($line->supplier_id === null || $line->signed_balance === 0) {
                    continue;
                }

                if ($supplierIds !== null && ! in_array($line->supplier_id, $supplierIds, true)) {
                    continue;
                }

                $balancesBySupplier[$line->supplier_id][$import->entity_id] = $line->signed_balance;
            }
        }

        return $balancesBySupplier;
    }

    /**
     * Libellé affichable d'une période : la balance étant désormais saisie
     * sur un intervalle de dates (period_start/period_end) et non plus un
     * simple mois, on affiche cet intervalle plutôt que le clé technique
     * « period » (AAAA-MM), qui reste utilisée pour le regroupement interne
     * et les routes.
     */
    public function periodLabel(string $period): string
    {
        $start = BalanceImport::where('period', $period)->min('period_start');
        $end = BalanceImport::where('period', $period)->max('period_end');

        if ($start === null || $end === null) {
            return $period;
        }

        return Carbon::parse($start)->format('d/m/Y').' – '.Carbon::parse($end)->format('d/m/Y');
    }

    /**
     * Résout des identifiants de lignes de balance en modèles, avec leur
     * import/entité chargés : base commune de createForLines(),
     * previewForLines() et duplicateLines(), pour qu'aucune des trois ne
     * revienne à balayer "toutes les lignes du fournisseur/période" —
     * seules les lignes explicitement données par id sont retenues.
     *
     * @param  array<int, int>  $lineIds
     * @return Collection<int, BalanceLine>
     */
    private function resolveLines(array $lineIds): Collection
    {
        return BalanceLine::whereIn('id', array_map('intval', $lineIds))
            ->with(['import.entity'])
            ->get();
    }

    /**
     * Détail ligne par ligne (par opposition à collectSignificantBalancesBySupplier,
     * qui agrège par entité) : nécessaire pour permettre la modification/suppression
     * d'une ligne de balance précise depuis l'écran de création de campagne, et
     * pour afficher chaque ligne séparément (y compris les doublons), sans
     * jamais en masquer une au profit d'une autre.
     *
     * @return array<int, array<int, array{id: int, import_id: int, entity_id: int, entity_name: string, period_start: string, period_end: string, signed_balance: int, imported_at: string}>> supplier_id => lignes
     */
    private function detailedLinesBySupplier(string $period): array
    {
        $imports = BalanceImport::where('period', $period)->with(['lines', 'entity'])->get();

        $linesBySupplier = [];

        foreach ($imports as $import) {
            foreach ($import->lines as $line) {
                if ($line->supplier_id === null || $line->signed_balance === 0) {
                    continue;
                }

                $linesBySupplier[$line->supplier_id][] = [
                    'id' => $line->id,
                    'import_id' => $import->id,
                    'entity_id' => $import->entity_id,
                    'entity_name' => $import->entity->name,
                    'period_start' => $import->period_start?->format('d/m/Y') ?? '',
                    'period_end' => $import->period_end?->format('d/m/Y') ?? '',
                    'signed_balance' => $line->signed_balance,
                    'imported_at' => $import->imported_at->toDateTimeString(),
                ];
            }
        }

        return $linesBySupplier;
    }
}
