<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Gestion des utilisateurs
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md border border-status-success/30 bg-green-50 dark:bg-green-900/20 px-4 py-3 text-sm text-status-success">
                    {{ session('status') }}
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

            <form method="GET" action="{{ route('users.index') }}">
                <x-text-input type="search" name="q" value="{{ $search }}"
                    placeholder="Rechercher par nom ou e-mail…"
                    class="block w-full sm:w-80" />
            </form>

            @if ($users->isEmpty())
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-sm text-gray-600 dark:text-gray-400">
                    Aucun utilisateur trouvé.
                </div>
            @else
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/40">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nom</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">E-mail</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rôle</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($users as $user)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $user->name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                        @if ($user->id === auth()->id())
                                            {{ $user->role }}
                                        @else
                                            <form method="POST" action="{{ route('users.update-role', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <select name="role" onchange="this.form.submit()"
                                                    class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                                    <option value="agent" @selected($user->role === 'agent')>agent</option>
                                                    <option value="admin" @selected($user->role === 'admin')>admin</option>
                                                </select>
                                            </form>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        @if ($user->active)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-status-success dark:bg-green-900/40">
                                                Actif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-status-danger dark:bg-red-900/40">
                                                Désactivé
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        @if ($user->active)
                                            <form method="POST" action="{{ route('users.deactivate', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-status-danger hover:underline">
                                                    Désactiver
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('users.activate', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-brand-600 hover:underline">
                                                    Activer
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div>{{ $users->links() }}</div>
            @endif

        </div>
    </div>
</x-app-layout>
