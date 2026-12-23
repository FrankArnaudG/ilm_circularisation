<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-2" x-data="{ open: false }">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Rapprochement des écarts
            </h2>

            <button type="button" @click="open = !open" @click.outside="open = false"
                aria-label="Qu'est-ce que cet écran ?"
                class="relative inline-flex h-5 w-5 items-center justify-center rounded-full bg-brand-100 text-brand-700 text-xs font-bold hover:bg-brand-200 dark:bg-brand-900 dark:text-brand-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                i

                <div x-show="open" x-cloak
                    class="absolute left-0 top-7 z-10 w-80 rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 text-left text-sm font-normal text-gray-700 dark:text-gray-300 shadow-lg">
                    <p class="mb-2">
                        Cet écran compare, pour chaque déclaration reçue, notre <strong>solde
                        comptable</strong> au <strong>solde déclaré par le fournisseur</strong>.
                        Un écart dans la tolérance de la campagne est automatiquement marqué
                        <em>réciproque</em>.
                    </p>
                    <p>
                        Un écart hors tolérance doit être qualifié (expliqué ou non) avec une note
                        interne, puis validé pour clore la ligne.
                    </p>
                </div>
            </button>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md border border-status-success/30 bg-green-50 dark:bg-green-900/20 px-4 py-3 text-sm text-status-success">
                    {{ session('status') }}
                </div>
            @endif

            @if ($requestIdFilter)
                <div class="rounded-md border border-brand-300 bg-brand-50 dark:bg-brand-900/20 px-4 py-3 text-sm text-brand-700 dark:text-brand-300 flex items-center justify-between gap-4">
                    <span>Affichage filtré sur la demande concernée uniquement.</span>
                    <a href="{{ route('reconciliation.index', $statusFilter ? ['statut' => $statusFilter] : []) }}" class="underline whitespace-nowrap">
                        Voir toutes les lignes
                    </a>
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-md border border-status-danger/30 bg-red-50 dark:bg-red-900/20 px-4 py-3">
                    <ul class="list-disc list-inside text-sm text-status-danger">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex flex-wrap gap-2 text-sm">
                @php
                    $tabs = [
                        null => 'Tous',
                        'ECART_A_JUSTIFIER' => 'À justifier',
                        'ECART_EXPLIQUE' => 'Expliqués',
                        'ECART_NON_EXPLIQUE' => 'Non expliqués',
                        'RECIPROQUE' => 'Réciproques',
                        'VALIDE' => 'Validés',
                    ];
                @endphp
                @foreach ($tabs as $value => $label)
                    <a href="{{ route('reconciliation.index', array_filter(['statut' => $value, 'request_id' => $requestIdFilter, 'date_debut' => $dateDebut, 'date_fin' => $dateFin, 'supplier_id' => $supplierFilter, 'entity_id' => $entityFilter, 'ecart' => $gapFilter])) }}"
                        class="px-3 py-1.5 rounded-full border {{ $statusFilter === $value ? 'bg-brand-600 text-white border-brand-600' : 'border-gray-300 text-gray-600 dark:border-gray-700 dark:text-gray-300' }}">
                        {{ $label }}
                        @if ($value && $counts->get($value))
                            ({{ $counts->get($value) }})
                        @endif
                    </a>
                @endforeach
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4 flex flex-wrap items-end justify-between gap-4">
                <form method="GET" action="{{ route('reconciliation.index') }}" class="flex flex-wrap items-end gap-3 text-sm">
                    @if ($statusFilter)
                        <input type="hidden" name="statut" value="{{ $statusFilter }}">
                    @endif
                    @if ($requestIdFilter)
                        <input type="hidden" name="request_id" value="{{ $requestIdFilter }}">
                    @endif

                    <div>
                        <label for="supplier_id" class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Fournisseur</label>
                        <select id="supplier_id" name="supplier_id" onchange="swupSubmitForm(this.form)"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                            <option value="">Tous</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((string) $supplierFilter === (string) $supplier->id)>
                                    {{ $supplier->unified_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="entity_id" class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Entité</label>
                        <select id="entity_id" name="entity_id" onchange="swupSubmitForm(this.form)"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                            <option value="">Toutes</option>
                            @foreach ($entities as $entity)
                                <option value="{{ $entity->id }}" @selected((string) $entityFilter === (string) $entity->id)>
                                    {{ $entity->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ecart" class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Écart</label>
                        <select id="ecart" name="ecart" onchange="swupSubmitForm(this.form)"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                            <option value="" @selected(! $gapFilter)>Tout</option>
                            <option value="avec" @selected($gapFilter === 'avec')>Avec écart</option>
                            <option value="sans" @selected($gapFilter === 'sans')>Sans écart</option>
                        </select>
                    </div>
                    <div>
                        <label for="date_debut" class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Du</label>
                        <input type="date" id="date_debut" name="date_debut" value="{{ $dateDebut }}" onchange="swupSubmitForm(this.form)"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                    </div>
                    <div>
                        <label for="date_fin" class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Au</label>
                        <input type="date" id="date_fin" name="date_fin" value="{{ $dateFin }}" onchange="swupSubmitForm(this.form)"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                    </div>

                    @if ($dateDebut || $dateFin || $supplierFilter || $entityFilter || $gapFilter)
                        <a href="{{ route('reconciliation.index', array_filter(['statut' => $statusFilter, 'request_id' => $requestIdFilter])) }}" class="text-xs text-gray-500 underline">
                            Réinitialiser les filtres
                        </a>
                    @endif
                </form>

                <div class="flex gap-2">
                    <a href="{{ route('reconciliation.export.pdf.preview', array_filter(['statut' => $statusFilter, 'request_id' => $requestIdFilter, 'date_debut' => $dateDebut, 'date_fin' => $dateFin, 'supplier_id' => $supplierFilter, 'entity_id' => $entityFilter, 'ecart' => $gapFilter])) }}" data-no-swup
                        target="_blank" rel="noopener"
                        class="px-3 py-2 rounded-md border border-gray-300 dark:border-gray-700 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                        Visualiser PDF
                    </a>
                    <a href="{{ route('reconciliation.export.pdf', array_filter(['statut' => $statusFilter, 'request_id' => $requestIdFilter, 'date_debut' => $dateDebut, 'date_fin' => $dateFin, 'supplier_id' => $supplierFilter, 'entity_id' => $entityFilter, 'ecart' => $gapFilter])) }}" data-no-swup
                        class="px-3 py-2 rounded-md border border-gray-300 dark:border-gray-700 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                        Export PDF
                    </a>
                    <a href="{{ route('reconciliation.export.excel', array_filter(['statut' => $statusFilter, 'request_id' => $requestIdFilter, 'date_debut' => $dateDebut, 'date_fin' => $dateFin, 'supplier_id' => $supplierFilter, 'entity_id' => $entityFilter, 'ecart' => $gapFilter])) }}" data-no-swup
                        class="px-3 py-2 rounded-md border border-gray-300 dark:border-gray-700 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                        Export Excel
                    </a>
                </div>
            </div>

            @if ($lines->isEmpty())
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-sm text-gray-600 dark:text-gray-400">
                    Aucune ligne à afficher pour ce filtre.
                </div>
            @else
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg">
                    <div class="overflow-auto max-h-[70vh]">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/40 sticky top-0 z-10">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fournisseur</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Entité</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Du</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Au</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Solde comptable</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Solde FRS</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Écart</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($lines as $line)
                                <tr x-data="{ noteMode: null, detailsOpen: false }">
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $line->request->supplier->unified_name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $line->entity->name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $line->period_start ? \Illuminate\Support\Carbon::parse($line->period_start)->format('d/m/Y') : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $line->period_end ? \Illuminate\Support\Carbon::parse($line->period_end)->format('d/m/Y') : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300">
                                        {{ \App\Support\Money::formatEuros($line->book_balance_snapshot) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300">
                                        {{ \App\Support\Money::formatEuros($line->normalized_balance ?? 0) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-medium {{ $line->gap === 0 ? 'text-status-success' : 'text-status-warning' }}">
                                        {{ \App\Support\Money::formatEuros($line->gap ?? 0) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex flex-col gap-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($line->status === 'ECART_A_JUSTIFIER')
                                                    <button type="button" @click="noteMode = noteMode === 'explain' ? null : 'explain'"
                                                        class="px-2 py-1 text-xs rounded-md bg-status-success/10 text-status-success hover:bg-status-success/20">
                                                        Expliquer
                                                    </button>
                                                    <button type="button" @click="noteMode = noteMode === 'unexplain' ? null : 'unexplain'"
                                                        class="px-2 py-1 text-xs rounded-md bg-status-danger/10 text-status-danger hover:bg-status-danger/20">
                                                        Non expliqué
                                                    </button>
                                                @elseif (in_array($line->status, ['RECIPROQUE', 'ECART_EXPLIQUE', 'ECART_NON_EXPLIQUE']))
                                                    <form method="POST" action="{{ route('reconciliation.validate', $line) }}">
                                                        @csrf
                                                        <button type="submit"
                                                            class="px-2 py-1 text-xs rounded-md bg-brand-600 text-white hover:bg-brand-700">
                                                            Valider
                                                        </button>
                                                    </form>
                                                @endif

                                                {{-- Badge de qualification : persiste même après validation (le
                                                    statut, lui, devient "VALIDE" et perd cette information — voir
                                                    la colonne qualification). Le texte de la note interne, lui,
                                                    reste réservé au détail (modale), jamais affiché ici. --}}
                                                @if ($line->qualification === 'EXPLIQUE')
                                                    <span class="px-2 py-0.5 text-xs rounded-full bg-status-success/10 text-status-success font-medium">Expliqué</span>
                                                @elseif ($line->qualification === 'NON_EXPLIQUE')
                                                    <span class="px-2 py-0.5 text-xs rounded-full bg-status-danger/10 text-status-danger font-medium">Non expliqué</span>
                                                @elseif ($line->status === 'RECIPROQUE')
                                                    <span class="px-2 py-0.5 text-xs rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-medium">Réciproque</span>
                                                @endif

                                                @if ($line->status === 'VALIDE')
                                                    <span class="px-2 py-0.5 text-xs rounded-full bg-brand-100 dark:bg-brand-900 text-brand-700 dark:text-brand-200 font-medium">Validé</span>
                                                @endif

                                                @if (in_array($line->status, ['ECART_A_JUSTIFIER', 'RECIPROQUE', 'ECART_EXPLIQUE', 'ECART_NON_EXPLIQUE', 'VALIDE']))
                                                    <button type="button" @click="detailsOpen = true" aria-label="Voir le détail de la déclaration du fournisseur"
                                                        class="inline-flex items-center justify-center p-1.5 rounded-md text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                                                        <svg class="h-4 w-4" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        </svg>
                                                    </button>
                                                @endif
                                            </div>

                                            @if ($line->status === 'ECART_A_JUSTIFIER')
                                                <form x-show="noteMode === 'explain'" x-cloak method="POST"
                                                    action="{{ route('reconciliation.explain', $line) }}" class="flex flex-col gap-2">
                                                    @csrf
                                                    <textarea name="internal_note" rows="2" required placeholder="Justification de l'écart..."
                                                        class="text-xs rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"></textarea>
                                                    <button type="submit" class="self-start px-2 py-1 text-xs rounded-md bg-brand-600 text-white">Confirmer</button>
                                                </form>

                                                <form x-show="noteMode === 'unexplain'" x-cloak method="POST"
                                                    action="{{ route('reconciliation.unexplain', $line) }}" class="flex flex-col gap-2">
                                                    @csrf
                                                    <textarea name="internal_note" rows="2" required placeholder="Motif de non-explication..."
                                                        class="text-xs rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"></textarea>
                                                    <button type="submit" class="self-start px-2 py-1 text-xs rounded-md bg-brand-600 text-white">Confirmer</button>
                                                </form>
                                            @endif
                                        </div>

                                        @if (in_array($line->status, ['ECART_A_JUSTIFIER', 'RECIPROQUE', 'ECART_EXPLIQUE', 'ECART_NON_EXPLIQUE', 'VALIDE']))
                                            @include('reconciliation._declaration-details-modal', ['line' => $line])
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
