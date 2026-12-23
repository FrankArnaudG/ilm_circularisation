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
                        @if ($message->attachments->isNotEmpty())
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($message->attachments as $attachment)
                                    <a href="{{ route('line-conversation.attachment.download', [$token, $attachment]) }}"
                                        title="{{ $attachment->file->original_name }}"
                                        class="inline-flex items-center gap-1.5 pl-2 pr-2.5 py-1 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <svg class="h-3.5 w-3.5 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 3a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5H7z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 3v5h5" />
                                        </svg>
                                    </a>
                                @endforeach
                            </div>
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

                <div x-data="{
                        files: [],
                        addFiles(event) {
                            this.files = [...this.files, ...Array.from(event.target.files)];
                            this.syncInput();
                        },
                        removeFile(index) {
                            this.files.splice(index, 1);
                            this.syncInput();
                        },
                        syncInput() {
                            const dt = new DataTransfer();
                            this.files.forEach(file => dt.items.add(file));
                            this.$refs.fileInput.files = dt.files;
                        },
                    }">
                    <div x-show="files.length > 0" x-cloak class="flex flex-wrap gap-2 mb-3">
                        <template x-for="(file, index) in files" :key="file.name + file.size">
                            <span :title="file.name"
                                class="inline-flex items-center gap-1.5 pl-2 pr-1 py-1 rounded-full bg-gray-100 dark:bg-gray-700 text-xs text-gray-600 dark:text-gray-300">
                                <svg class="h-3.5 w-3.5 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 3a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5H7z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 3v5h5" />
                                </svg>
                                <button type="button" @click="removeFile(index)" aria-label="Retirer ce fichier"
                                    class="rounded-full hover:bg-gray-200 dark:hover:bg-gray-600 p-0.5">
                                    <svg class="h-3 w-3" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </span>
                        </template>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-brand-600 border border-transparent rounded-md font-semibold text-sm text-white uppercase tracking-widest hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Envoyer
                        </button>
                        <label for="file" aria-label="Joindre un ou plusieurs fichiers"
                            class="inline-flex items-center justify-center h-9 w-9 rounded-full text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer">
                            <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 10-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                            </svg>
                        </label>
                        <input type="file" id="file" name="attachments[]" multiple x-ref="fileInput"
                            @change="addFiles($event)" class="sr-only">
                    </div>
                </div>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-500">
            Ce lien est strictement personnel et confidentiel. Vos données sont transmises de façon sécurisée.
        </p>
    </main>
</body>

</html>
