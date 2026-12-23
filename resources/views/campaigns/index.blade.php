<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Circularisation
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="flex justify-end">
                <a href="{{ route('campaigns.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-brand-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-brand-700">
                    Créer une campagne
                </a>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                @if ($campaigns->isEmpty())
                    <p class="p-6 text-sm text-gray-500 dark:text-gray-400">Aucune campagne pour l'instant.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/40">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fournisseur</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Demandes</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date d'arrêté</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date limite de réponse</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($campaigns as $campaign)
                                @php
                                    $supplierNames = $campaign->requests->pluck('supplier.unified_name')->filter()->unique()->values();
                                    $supplierLabel = $supplierNames->count() > 3
                                        ? $supplierNames->take(3)->implode(', ').'…'
                                        : $supplierNames->implode(', ');
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300" title="{{ $supplierNames->implode(', ') }}">{{ $supplierLabel ?: '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $campaign->status }}</td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300">{{ $campaign->requests_count }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $campaign->cutoff_date->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $campaign->due_date->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 text-sm text-right">
                                        <a href="{{ route('campaigns.show', $campaign) }}" class="text-brand-600 hover:underline">Voir →</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            {{ $campaigns->links() }}

        </div>
    </div>
</x-app-layout>
