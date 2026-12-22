<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Tableau de bord
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6">
                    <div class="text-xs uppercase text-gray-500">Campagnes ouvertes</div>
                    <div class="text-2xl font-semibold text-gray-800 dark:text-gray-200">
                        {{ $summary['campaigns_by_status']->get('open', 0) }}
                    </div>
                    <div class="text-xs text-gray-400 mt-1">
                        {{ $summary['campaigns_by_status']->get('draft', 0) }} en brouillon ·
                        {{ $summary['campaigns_by_status']->get('closed', 0) }} clôturées
                    </div>
                    <a href="{{ route('campaigns.index') }}" class="text-xs text-brand-600 hover:underline">Voir tout →</a>
                </div>

                <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6">
                    <div class="text-xs uppercase text-gray-500">Écarts à justifier</div>
                    <div class="text-2xl font-semibold {{ $summary['lines_by_status']->get('ECART_A_JUSTIFIER', 0) > 0 ? 'text-status-warning' : 'text-gray-800 dark:text-gray-200' }}">
                        {{ $summary['lines_by_status']->get('ECART_A_JUSTIFIER', 0) }}
                    </div>
                    @if ($summary['lines_by_status']->get('ECART_A_JUSTIFIER', 0) > 0)
                        <a href="{{ route('reconciliation.index', ['statut' => 'ECART_A_JUSTIFIER']) }}" class="text-xs text-brand-600 hover:underline">Traiter →</a>
                    @endif
                </div>

                <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6">
                    <div class="text-xs uppercase text-gray-500">Montant total en écart</div>
                    <div class="text-2xl font-semibold text-gray-800 dark:text-gray-200">
                        {{ \App\Support\Money::formatEuros($summary['total_outstanding_gap_cents']) }}
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6">
                <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">Répartition des lignes de circularisation</h3>
                <div class="flex flex-wrap gap-3 text-sm">
                    @forelse ($summary['lines_by_status'] as $status => $total)
                        <span class="px-3 py-1.5 rounded-full bg-gray-100 dark:bg-gray-900/40 text-gray-700 dark:text-gray-300">
                            {{ $status }} : <strong>{{ $total }}</strong>
                        </span>
                    @empty
                        <span class="text-gray-500">Aucune ligne pour l'instant.</span>
                    @endforelse
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Campagnes récentes</h3>
                </div>

                @if ($summary['recent_campaigns']->isEmpty())
                    <div class="p-6 text-sm text-gray-500">
                        Aucune campagne créée pour l'instant.
                        <a href="{{ route('campaigns.create') }}" class="text-brand-600 hover:underline">Créer une campagne</a>
                    </div>
                @else
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/40">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Période</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Demandes</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($summary['recent_campaigns'] as $campaign)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $campaign->period_label }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $campaign->status }}</td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300">{{ $campaign->requests_count }}</td>
                                    <td class="px-4 py-3 text-sm text-right">
                                        <a href="{{ route('campaigns.show', $campaign) }}" class="text-brand-600 hover:underline">Voir →</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
