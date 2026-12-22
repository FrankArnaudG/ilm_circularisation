<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-2" x-data="{ open: false }">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Créer une campagne de circularisation
            </h2>

            <button type="button" @click="open = !open" @click.outside="open = false"
                aria-label="Qu'est-ce que cette étape ?"
                class="relative inline-flex h-5 w-5 items-center justify-center rounded-full bg-brand-100 text-brand-700 text-xs font-bold hover:bg-brand-200 dark:bg-brand-900 dark:text-brand-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                i

                <div x-show="open" x-cloak
                    class="absolute left-0 top-7 z-10 w-80 rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 text-left text-sm font-normal text-gray-700 dark:text-gray-300 shadow-lg">
                    <p class="mb-2">
                        Tu choisis les <strong>lignes de balance</strong> à inclure, une par une :
                        seules celles que tu coches sont envoyées, jamais une autre entité du même
                        fournisseur ajoutée automatiquement. Plusieurs lignes d'un même fournisseur
                        pour une même période partagent un seul lien sécurisé à usage unique, mais
                        chaque solde reste celui de sa ligne, jamais additionné à un autre.
                    </p>
                    <p class="mb-2">
                        Le solde comptable est figé dans la campagne au moment de sa création
                        (« snapshot ») : une réimportation de balance ultérieure ne le modifiera
                        plus jamais.
                    </p>
                    <p>
                        À la confirmation, un e-mail d'invitation avec le lien sécurisé est
                        envoyé automatiquement au contact principal de chaque fournisseur.
                    </p>
                </div>
            </button>
        </div>
    </x-slot>

    @php
        // Arrivée depuis « Lancer la campagne » après création d'une balance
        // (pas une resoumission de formulaire invalide) : on pré-sélectionne
        // directement LA ligne qui vient d'être créée, jamais les autres
        // lignes/entités du même fournisseur — ouvrir « cette » campagne
        // prête à partir plutôt qu'un formulaire vide ou un lot plus large.
        if (old('line_ids') !== null) {
            $initialSelections = collect(old('line_ids'))->map(fn($id) => (int) $id)->values()->all();
        } elseif ($selectedLineId) {
            $initialSelections = [(int) $selectedLineId];
        } else {
            $initialSelections = [];
        }

        // Détail ligne par ligne (une ligne de balance = un montant + une
        // entité), nécessaire pour permettre la modification/suppression
        // d'une ligne précise depuis cette page, sans passer par la page
        // Balances (une ligne peut provenir de n'importe quelle entité/import).
        $linesByPeriodSupplier = $supplierRows
            ->filter(fn($row) => $row['supplier_id'] !== null)
            ->mapWithKeys(fn($row) => [
                $row['period'] . '|' . $row['supplier_id'] => collect($row['lines'])->map(fn($line) => [
                    'id' => $line['id'],
                    'import_id' => $line['import_id'],
                    'entity_name' => $line['entity_name'],
                    'amount' => str_replace(' €', '', \App\Support\Money::formatEuros($line['signed_balance'])),
                    'period_start' => $line['period_start'],
                    'period_end' => $line['period_end'],
                ])->values(),
            ]);

        // Maps indexées par ligne (et non par fournisseur/période), pour
        // que la sélection reste strictement ligne par ligne côté client
        // aussi : jamais de déduction "toutes les lignes de ce fournisseur".
        $eligibleRows = $supplierRows->filter(fn($row) => $row['line_id'] !== null);
        $supplierNamesByLineId = $eligibleRows->pluck('supplier_name', 'line_id');
        $periodsByLineId = $eligibleRows->pluck('period', 'line_id');
        $periodEndsByLineId = $eligibleRows->pluck('period_end', 'line_id');
    @endphp

    <div class="py-12" x-data="{
            search: '',
            selections: {{ \Illuminate\Support\Js::from($initialSelections) }},
            supplierNamesById: {{ \Illuminate\Support\Js::from($supplierRows->filter(fn($row) => $row['supplier_id'] !== null)->pluck('supplier_name', 'supplier_id')) }},
            supplierNamesByLineId: {{ \Illuminate\Support\Js::from($supplierNamesByLineId) }},
            periodsByLineId: {{ \Illuminate\Support\Js::from($periodsByLineId) }},
            periodEndsByLineId: {{ \Illuminate\Support\Js::from($periodEndsByLineId) }},
            periodLabelsByPeriod: {{ \Illuminate\Support\Js::from($periodLabels) }},
            periodEndsByPeriod: {{ \Illuminate\Support\Js::from($periodEnds) }},
            linesByPeriodSupplier: {{ \Illuminate\Support\Js::from($linesByPeriodSupplier) }},
            csrfToken: {{ \Illuminate\Support\Js::from(csrf_token()) }},
            cutoffDate: {{ \Illuminate\Support\Js::from(old('cutoff_date', '')) }},
            lineEditor: { open: false, supplierName: '', periodLabel: '', lines: [] },
            get selectedPeriods() {
                return [...new Set(this.selections.map(id => this.periodsByLineId[id]))];
            },
            get periodLabel() {
                return this.selectedPeriods.map(p => this.periodLabelsByPeriod[p] || p).join(', ');
            },
            maxPeriodEnd(periods) {
                const ends = periods.map(p => this.periodEndsByPeriod[p]).filter(Boolean).sort();
                return ends.length ? ends[ends.length - 1] : '';
            },
            openLineEditor(period, supplierId) {
                this.lineEditor = {
                    open: true,
                    supplierName: this.supplierNamesById[supplierId] || '',
                    periodLabel: this.periodLabelsByPeriod[period] || period,
                    lines: this.linesByPeriodSupplier[period + '|' + supplierId] || [],
                };
            },
            isSelected(lineId) {
                return this.selections.includes(lineId);
            },
            toggleLine(lineId) {
                const index = this.selections.indexOf(lineId);
                if (index === -1) {
                    this.selections.push(lineId);
                } else {
                    this.selections.splice(index, 1);
                }
            },
            launchSingle(lineId) {
                this.selections = [lineId];
                this.cutoffDate = this.periodEndsByLineId[lineId] || '';
                this.submitLaunch();
            },
            launchSelection() {
                this.cutoffDate = this.maxPeriodEnd(this.selectedPeriods);
                this.submitLaunch();
            },
            // La date d'arrêté est déjà calculée automatiquement (dernière
            // date « Au » de la/les période(s) sélectionnée(s)) et la
            // tolérance est fixe à 0 € (décision produit) : il ne reste donc
            // plus rien à confirmer avant de prévisualiser, d'où l'envoi
            // direct sans modale intermédiaire. Navigue en GET (plutôt qu'un
            // POST de formulaire) pour que line_ids/cutoff_date se retrouvent
            // dans l'URL : un refresh ou un retour navigateur recalcule alors
            // la même prévisualisation (rien n'est persisté à cette étape).
            submitLaunch() {
                const params = new URLSearchParams();
                params.append('cutoff_date', this.cutoffDate);
                this.selections.forEach((lineId) => params.append('line_ids[]', lineId));

                window.location.href = '{{ route('campaigns.preview') }}?' + params.toString();
            },
            get selectedNames() {
                return [...new Set(this.selections.map(id => this.supplierNamesByLineId[id]))].filter(Boolean).join(', ');
            },
        }" x-init="if (!cutoffDate && selectedPeriods.length) cutoffDate = maxPeriodEnd(selectedPeriods)">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if ($errors->any())
                <div class="rounded-md border border-status-danger/30 bg-red-50 dark:bg-red-900/20 px-4 py-3">
                    <ul class="list-disc list-inside text-sm text-status-danger">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Périodes importées : éligibles / non éligibles / déjà une campagne -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-3">Périodes importées</h3>

                    <input type="text" x-model="search"
                        placeholder="Rechercher un fournisseur, une entité ou une période…"
                        class="block w-full max-w-md rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>

                @if ($supplierRows->isEmpty())
                    <p class="p-6 text-sm text-gray-600 dark:text-gray-400">
                        Aucune balance importée pour l'instant.
                    </p>
                @else
                    <div x-show="selections.length > 0" x-cloak
                        class="flex items-center justify-between gap-4 px-4 py-3 bg-brand-50 dark:bg-brand-900/20 border-b border-gray-100 dark:border-gray-700 text-sm">
                        <span class="text-brand-800 dark:text-brand-200">
                            <span x-text="selections.length"></span> ligne(s) sélectionnée(s) — <span
                                x-text="selectedNames"></span>
                        </span>
                        <div class="flex items-center gap-3">
                            <button type="button" @click="launchSelection()"
                                class="text-brand-600 hover:text-brand-700 underline font-medium">
                                Lancer la sélection
                            </button>
                            <button type="button" @click="selections = []"
                                class="text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                                Annuler
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/40">
                                <tr>
                                    <th class="px-4 py-3"></th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Fournisseur</th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Entité</th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Période</th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Montant</th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($supplierRows as $row)
                                    @php
                                        $category = $row['supplier_id'] !== null ? 'eligible' : 'ineligible';
                                    @endphp
                                    @php
                                        $searchText = mb_strtolower(trim(($row['supplier_name'] ?? '') . ' ' . implode(' ', $row['entity_names']) . ' ' . $row['period_label']));
                                    @endphp
                                    <tr
                                        x-show="!search || {{ \Illuminate\Support\Js::from($searchText) }}.includes(search.toLowerCase())">
                                        <td class="px-4 py-3">
                                            @if ($category === 'eligible')
                                                <input type="checkbox"
                                                    @change="toggleLine({{ $row['line_id'] }})"
                                                    :checked="isSelected({{ $row['line_id'] }})"
                                                    class="rounded border-gray-300 dark:border-gray-700 text-brand-600 focus:ring-brand-500">
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">
                                            {{ $row['supplier_name'] ?? '—' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                            {{ empty($row['entity_names']) ? '—' : implode(', ', $row['entity_names']) }}
                                        </td>
                                        <td
                                            class="px-4 py-3 text-sm font-mono text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                            {{ $row['period_label'] }}
                                        </td>
                                        <td
                                            class="px-4 py-3 text-sm text-right font-mono tabular-nums text-gray-900 dark:text-gray-100">
                                            {{ \App\Support\Money::formatEuros($row['total_cents']) }}
                                        </td>
                                        <td class="px-4 py-3 text-sm whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-3">
                                                @if ($category === 'eligible')
                                                    <button type="button"
                                                        @click="launchSingle({{ $row['line_id'] }})"
                                                        class="text-brand-600 hover:text-brand-700 underline text-xs font-medium">
                                                        Lancer cette campagne
                                                    </button>
                                                @else
                                                    <span class="text-xs text-gray-400">Aucun solde significatif affecté</span>
                                                @endif

                                                @if ($category !== 'ineligible')
                                                    <button type="button"
                                                        @click="openLineEditor('{{ $row['period'] }}', {{ $row['supplier_id'] }})"
                                                        class="text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 underline text-xs font-medium">
                                                        Modifier / supprimer
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>

        <!-- Modale de modification / suppression des lignes de balance -->
        <div x-show="lineEditor.open" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 px-4">
            <div @click.outside="lineEditor.open = false" x-show="lineEditor.open" x-transition
                class="w-full max-w-lg bg-white dark:bg-gray-800 rounded-lg shadow-xl">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100"
                                x-text="'Lignes de balance — ' + lineEditor.supplierName + ' — ' + lineEditor.periodLabel">
                            </h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Modifier ou supprimer directement la ligne de balance importée.
                            </p>
                        </div>
                        <button type="button" @click="lineEditor.open = false" aria-label="Fermer"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-3">
                        <template x-for="line in lineEditor.lines" :key="line.id">
                            <div class="border border-gray-200 dark:border-gray-700 rounded-md p-3 space-y-2"
                                x-data="{ deleting: false, savingAmount: false, savingPeriod: false }">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                        x-text="line.entity_name"></span>

                                    <form method="POST" :action="'/balances/lignes/' + line.id"
                                        @submit="if (! confirm('Supprimer cette ligne de balance ?')) { $event.preventDefault(); } else { deleting = true; }">
                                        <input type="hidden" name="_token" :value="csrfToken">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" :disabled="deleting"
                                            class="inline-flex items-center gap-1.5 text-status-danger hover:underline text-xs font-medium whitespace-nowrap disabled:opacity-60 disabled:cursor-not-allowed disabled:no-underline">
                                            <svg x-show="deleting" x-cloak class="h-3 w-3 animate-spin" viewBox="0 0 24 24" fill="none">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                            </svg>
                                            <span x-text="deleting ? 'Suppression…' : 'Supprimer'"></span>
                                        </button>
                                    </form>
                                </div>

                                <form method="POST" :action="'/balances/lignes/' + line.id"
                                    class="flex items-center gap-2" @submit="savingAmount = true">
                                    <input type="hidden" name="_token" :value="csrfToken">
                                    <input type="hidden" name="_method" value="PUT">
                                    <label class="text-xs text-gray-500 dark:text-gray-400">Montant</label>
                                    <input type="text" name="signed_balance" x-model="line.amount"
                                        class="w-28 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm text-right font-mono">
                                    <button type="submit" :disabled="savingAmount"
                                        class="inline-flex items-center gap-1.5 text-brand-600 hover:text-brand-700 underline text-xs font-medium whitespace-nowrap disabled:opacity-60 disabled:cursor-not-allowed disabled:no-underline">
                                        <svg x-show="savingAmount" x-cloak class="h-3 w-3 animate-spin" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                        </svg>
                                        <span x-text="savingAmount ? 'Enregistrement…' : 'Enregistrer'"></span>
                                    </button>
                                </form>

                                <form method="POST" :action="'/balances/imports/' + line.import_id + '/periode'"
                                    class="flex items-center gap-2" @submit="savingPeriod = true">
                                    <input type="hidden" name="_token" :value="csrfToken">
                                    <input type="hidden" name="_method" value="PUT">
                                    <label class="text-xs text-gray-500 dark:text-gray-400">Période</label>
                                    <input type="text" name="period_start" x-model="line.period_start"
                                        placeholder="jj/mm/aaaa"
                                        class="w-24 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm font-mono">
                                    <span class="text-gray-400">—</span>
                                    <input type="text" name="period_end" x-model="line.period_end"
                                        placeholder="jj/mm/aaaa"
                                        class="w-24 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm font-mono">
                                    <button type="submit" :disabled="savingPeriod"
                                        class="inline-flex items-center gap-1.5 text-brand-600 hover:text-brand-700 underline text-xs font-medium whitespace-nowrap disabled:opacity-60 disabled:cursor-not-allowed disabled:no-underline">
                                        <svg x-show="savingPeriod" x-cloak class="h-3 w-3 animate-spin" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                        </svg>
                                        <span x-text="savingPeriod ? 'Enregistrement…' : 'Enregistrer'"></span>
                                    </button>
                                </form>
                            </div>
                        </template>

                        <p x-show="lineEditor.lines.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                            Aucune ligne de balance pour ce fournisseur sur cette période.
                        </p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>