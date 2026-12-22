<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Journal d'audit
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="flex flex-wrap gap-2 text-sm">
                <a href="{{ route('audit.index') }}"
                    class="px-3 py-1.5 rounded-full border {{ $actionFilter ? 'border-gray-300 text-gray-600 dark:border-gray-700 dark:text-gray-300' : 'bg-brand-600 text-white border-brand-600' }}">
                    Toutes les actions
                </a>
                @foreach ($actions as $action)
                    <a href="{{ route('audit.index', ['action' => $action]) }}"
                        class="px-3 py-1.5 rounded-full border {{ $actionFilter === $action ? 'bg-brand-600 text-white border-brand-600' : 'border-gray-300 text-gray-600 dark:border-gray-700 dark:text-gray-300' }}">
                        {{ $action }}
                    </a>
                @endforeach
            </div>

            @if ($entries->isEmpty())
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-sm text-gray-600 dark:text-gray-400">
                    Aucune entrée pour ce filtre.
                </div>
            @else
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/40">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Utilisateur</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Objet</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Avant</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Après</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($entries as $entry)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ $entry->at->format('d/m/Y H:i:s') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $entry->user?->name ?? 'Fournisseur (portail public)' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm font-mono text-gray-700 dark:text-gray-300">{{ $entry->action }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                        {{ class_basename($entry->object_type) }} #{{ $entry->object_id }}
                                    </td>
                                    <td class="px-4 py-3 text-xs font-mono text-gray-500 dark:text-gray-400">
                                        {{ $entry->before ? json_encode($entry->before, JSON_UNESCAPED_UNICODE) : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs font-mono text-gray-500 dark:text-gray-400">
                                        {{ $entry->after ? json_encode($entry->after, JSON_UNESCAPED_UNICODE) : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div>{{ $entries->links() }}</div>
            @endif

        </div>
    </div>
</x-app-layout>
