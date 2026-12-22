<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Campagne
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div
                    class="rounded-md border border-status-success/30 bg-green-50 dark:bg-green-900/20 px-4 py-3 text-sm text-status-success">
                    {{ session('status') }}
                </div>
            @endif

            <div
                class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-sm text-gray-700 dark:text-gray-300 grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div>
                    <div class="text-xs uppercase text-gray-500">Date d'arrêté</div>
                    <div>{{ $campaign->cutoff_date->format('d/m/Y') }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-500">Date limite</div>
                    <div>{{ $campaign->due_date->format('d/m/Y') }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-500">Tolérance</div>
                    <div>{{ \App\Support\Money::formatEuros($campaign->tolerance_cents) }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-500">Statut</div>
                    <div>{{ $campaign->status }}</div>
                </div>
            </div>

            @if ($campaign->status === 'closed')
                <div
                    class="rounded-md border border-gray-300 bg-gray-50 dark:bg-gray-900/40 px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                    Campagne clôturée : la période est verrouillée.
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Fournisseur</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Entités</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Solde figé</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Statut d'envoi</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Relance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($campaign->requests as $circulationRequest)
                            @php
                                $reminderDates = $reminderDatesByRequestId->get($circulationRequest->id, collect());
                                $hasPendingLines = $circulationRequest->lines->contains(fn($line) => in_array($line->status, ['NON_ENVOYE', 'ENVOYE', 'OUVERT'], true));
                            @endphp
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $circulationRequest->supplier->unified_name }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $circulationRequest->lines->pluck('entity.name')->implode(', ') }}
                                </td>
                                <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300">
                                    {{ \App\Support\Money::formatEuros($circulationRequest->lines->sum('book_balance_snapshot')) }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @if ($circulationRequest->email_status === 'sent')
                                        <span
                                            class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-900/20 px-2 py-0.5 text-xs font-medium text-status-info">
                                            Envoyé le {{ $circulationRequest->last_sent_at->format('d/m/Y H:i') }}
                                        </span>
                                    @elseif ($circulationRequest->email_status === 'relance')
                                        <span
                                            class="inline-flex items-center rounded-full bg-amber-50 dark:bg-amber-900/20 px-2 py-0.5 text-xs font-medium text-status-warning">
                                            Relancé le {{ $circulationRequest->last_sent_at->format('d/m/Y H:i') }}
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center rounded-full bg-amber-50 dark:bg-amber-900/20 px-2 py-0.5 text-xs font-medium text-status-warning">
                                            Non envoyé (pas de contact principal)
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="flex flex-col gap-1">
                                        @if ($campaign->status === 'open' && $hasPendingLines)
                                            <a href="{{ route('campaigns.remind.preview', $circulationRequest) }}"
                                                class="inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 hover:bg-gray-50 w-fit">
                                                Relancer maintenant
                                            </a>
                                        @elseif ($campaign->status === 'open')
                                            <span class="text-xs text-gray-500 dark:text-gray-400">Fournisseur déjà répondu</span>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif

                                        @if ($reminderDates->isNotEmpty())
                                            @php
                                                $lastDates = $reminderDates->reverse()->take(3)->map(fn($date) => $date->format('d/m/Y'));
                                                $datesLabel = $lastDates->implode(', ') . ($reminderDates->count() > 3 ? '…' : '');
                                            @endphp
                                            <span class="text-xs text-gray-500 dark:text-gray-400 cursor-help"
                                                title="Historique complet : {{ $reminderDates->map(fn($date) => $date->format('d/m/Y H:i'))->implode(', ') }}">
                                                {{ $reminderDates->count() }} relance(s), dernières : {{ $datesLabel }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</x-app-layout>