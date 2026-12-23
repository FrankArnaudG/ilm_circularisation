<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Conversation - {{ $line->request->supplier->unified_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-50 dark:bg-gray-900 h-screen flex flex-col overflow-hidden">
    <header class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 shrink-0">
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

    <main class="max-w-3xl w-full mx-auto px-4 py-6 flex-1 min-h-0 flex flex-col overflow-hidden">
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl overflow-hidden flex flex-col flex-1 min-h-0">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 shrink-0">
                <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                    Conversation - {{ $line->request->supplier->unified_name }}
                </h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Entité concernée : <strong class="text-gray-700 dark:text-gray-300">{{ $line->entity->name }}</strong>
                </p>
            </div>

            @if (session('status'))
                <div class="mx-6 mt-4 rounded-md border border-green-300 bg-green-50 dark:bg-green-900/20 px-4 py-3 text-sm text-green-800 dark:text-green-200 shrink-0">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mx-6 mt-4 rounded-md border border-status-danger/30 bg-red-50 dark:bg-red-900/20 px-4 py-3 shrink-0">
                    <ul class="list-disc list-inside text-sm text-status-danger">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Fil de la conversation : défilement interne uniquement, pour
                 que la zone de réponse reste toujours visible même quand
                 l'historique s'allonge. -->
            <div x-data x-ref="thread" x-init="$nextTick(() => $refs.thread.scrollTop = $refs.thread.scrollHeight)"
                class="flex-1 min-h-0 overflow-y-auto px-6 py-4 space-y-3 bg-gray-50 dark:bg-gray-900/40">
                @forelse ($line->messages as $message)
                    @php $isSupplier = $message->sender === 'fournisseur'; @endphp
                    <div class="flex {{ $isSupplier ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[85%] rounded-lg px-4 py-2.5 shadow-sm {{ $isSupplier ? 'bg-brand-600 text-white' : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200' }}">
                            <p class="text-xs font-semibold mb-1 {{ $isSupplier ? 'text-brand-100' : 'text-gray-500 dark:text-gray-400' }}">
                                {{ $isSupplier ? 'Vous' : 'Notre équipe comptable' }}
                                <span class="font-normal">· {{ $message->created_at->format('d/m/Y H:i') }}</span>
                            </p>
                            <p class="text-sm whitespace-pre-line">{{ $message->body }}</p>
                            @if ($message->attachments->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($message->attachments as $attachment)
                                        <a href="{{ route('line-conversation.attachment.download', [$token, $attachment]) }}"
                                            title="{{ $attachment->file->original_name }}"
                                            class="inline-flex items-center gap-2 max-w-[220px] pl-3 pr-3 py-1 rounded-md text-xs {{ $isSupplier ? 'bg-brand-700/60 hover:bg-brand-700' : 'bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600' }}">
                                            <span class="truncate font-semibold {{ $isSupplier ? 'text-white' : 'text-brand-700 dark:text-brand-300' }}">{{ $attachment->file->original_name }}</span>
                                            <span class="shrink-0 {{ $isSupplier ? 'text-brand-100' : 'text-gray-500 dark:text-gray-400' }}">({{ number_format($attachment->file->size / 1024, 0) }} Ko)</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Aucun message pour le moment.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('line-conversation.store', $token) }}" enctype="multipart/form-data"
                class="p-4 border-t border-gray-100 dark:border-gray-700 space-y-3 shrink-0 bg-white dark:bg-gray-800">
                <label class="sr-only" for="body">Votre réponse</label>
                <textarea id="body" name="body" rows="2" required placeholder="Écrivez votre réponse..."
                    class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 resize-none"></textarea>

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
                                class="inline-flex items-center gap-2 max-w-[260px] pl-3 pr-2 py-1.5 rounded-md bg-gray-100 dark:bg-gray-700 text-xs">
                                <span class="truncate font-semibold text-brand-700 dark:text-brand-300" x-text="file.name"></span>
                                <span class="shrink-0 text-gray-500 dark:text-gray-400" x-text="'(' + Math.round(file.size / 1024) + ' Ko)'"></span>
                                <button type="button" @click="removeFile(index)" aria-label="Retirer ce fichier"
                                    class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                    <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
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

        <p class="mt-3 shrink-0 text-center text-xs text-gray-400 dark:text-gray-500">
            Ce lien est strictement personnel et confidentiel. Vos données sont transmises de façon sécurisée.
        </p>
    </main>
</body>

</html>
