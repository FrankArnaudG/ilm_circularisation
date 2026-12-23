<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Conversation - {{ $line->request->supplier->unified_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-50 dark:bg-gray-900 min-h-screen">
    <header class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
        <div class="max-w-3xl mx-auto px-4 py-4 flex items-center gap-2">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-brand-600 text-white">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
            <span class="font-semibold text-gray-800 dark:text-gray-200">Portail de circularisation</span>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-10">
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl overflow-hidden">
            <div class="px-6 py-6 border-b border-gray-100 dark:border-gray-700">
                <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">
                    Conversation - {{ $line->request->supplier->unified_name }}
                </h1>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    Entité concernée : <strong class="text-gray-700 dark:text-gray-300">{{ $line->entity->name }}</strong>
                </p>
            </div>

            @if (session('status'))
                <div class="mx-6 mt-6 rounded-md border border-green-300 bg-green-50 dark:bg-green-900/20 px-4 py-3 text-sm text-green-800 dark:text-green-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mx-6 mt-6 rounded-md border border-status-danger/30 bg-red-50 dark:bg-red-900/20 px-4 py-3">
                    <ul class="list-disc list-inside text-sm text-status-danger">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="p-6 space-y-4">
                @forelse ($line->messages as $message)
                    <div class="rounded-lg border p-4 {{ $message->sender === 'fournisseur' ? 'border-brand-200 bg-brand-50 dark:border-brand-800 dark:bg-brand-900/20' : 'border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/40' }}">
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">
                            {{ $message->sender === 'fournisseur' ? 'Vous' : 'Notre équipe comptable' }}
                            <span class="font-normal">· {{ $message->created_at->format('d/m/Y H:i') }}</span>
                        </p>
                        <p class="text-sm text-gray-800 dark:text-gray-200 whitespace-pre-line">{{ $message->body }}</p>
                        @if ($message->file)
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                Pièce jointe : {{ $message->file->original_name }}
                            </p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Aucun message pour le moment.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('line-conversation.store', $token) }}" enctype="multipart/form-data"
                class="p-6 border-t border-gray-100 dark:border-gray-700 space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1" for="body">
                        Votre réponse
                    </label>
                    <textarea id="body" name="body" rows="4" required
                        class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                </div>

                <div x-data="{ fileName: null }">
                    <div class="flex items-center gap-3">
                        <label for="file"
                            class="shrink-0 cursor-pointer rounded-md bg-brand-50 dark:bg-brand-900/30 px-4 py-2 text-xs font-semibold text-brand-700 dark:text-brand-300 hover:bg-brand-100 dark:hover:bg-brand-900/50">
                            Choisir un fichier
                        </label>
                        <span class="text-sm text-gray-500 dark:text-gray-400"
                            x-text="fileName ?? 'Aucun fichier sélectionné'"></span>
                    </div>
                    <input type="file" id="file" name="file"
                        @change="fileName = $event.target.files[0]?.name ?? null" class="sr-only">
                </div>

                <button type="submit"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 bg-brand-600 border border-transparent rounded-md font-semibold text-sm text-white uppercase tracking-widest hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Envoyer
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-500">
            Ce lien est strictement personnel et confidentiel. Vos données sont transmises de façon sécurisée.
        </p>
    </main>
</body>

</html>
