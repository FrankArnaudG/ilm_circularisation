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

            <form method="GET" action="{{ route('campaigns.index') }}"
                class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4 flex flex-wrap items-end gap-4">
                <div>
                    <label for="status" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Statut</label>
                    <select id="status" name="status"
                        class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                        <option value="open" @selected($filters['status'] === 'open')>Ouvertes</option>
                        <option value="closed" @selected($filters['status'] === 'closed')>Clôturées</option>
                        <option value="all" @selected($filters['status'] === 'all')>Toutes</option>
                    </select>
                </div>

                <div>
                    <label for="supplier" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Fournisseur</label>
                    <input type="text" id="supplier" name="supplier" value="{{ $filters['supplier'] }}" placeholder="Nom du fournisseur"
                        class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                </div>

                <div>
                    <label for="date_from" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Date d'arrêté du</label>
                    <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] }}"
                        class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                </div>

                <div>
                    <label for="date_to" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">au</label>
                    <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] }}"
                        class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                </div>

                <div class="flex gap-2">
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-900">
                        Filtrer
                    </button>
                    <a href="{{ route('campaigns.index') }}"
                        class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-600 dark:text-gray-300 uppercase tracking-widest hover:bg-gray-50 dark:hover:bg-gray-700">
                        Réinitialiser
                    </a>
                </div>
            </form>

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
