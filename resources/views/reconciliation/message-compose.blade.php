<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Envoyer un mail - {{ $line->request->supplier->unified_name }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="{
            toEmail: {{ \Illuminate\Support\Js::from($primaryEmail ?? '') }},
            subject: '',
            message: '',
        }">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if ($errors->any())
                <div class="rounded-md border border-status-danger/30 bg-red-50 dark:bg-red-900/20 px-4 py-3">
                    <ul class="list-disc list-inside text-sm text-status-danger">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Fenêtre de composition, calquée sur l'interface de relance -->
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/40">
                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Nouveau message</h3>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    <div class="flex items-center gap-3 px-4 py-2">
                        <span class="w-12 shrink-0 text-sm text-gray-400">À</span>
                        <input id="to_email" name="to_email" form="message-form" type="email" x-model="toEmail"
                            placeholder="adresse@fournisseur.example"
                            class="flex-1 border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 p-0">
                    </div>
                    <div class="flex items-center gap-3 px-4 py-2">
                        <span class="w-12 shrink-0 text-sm text-gray-400">Objet</span>
                        <input id="subject" name="subject" form="message-form" type="text" x-model="subject"
                            placeholder="Objet du message"
                            class="flex-1 border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 p-0">
                    </div>
                </div>

                <div class="p-4">
                    <textarea id="message" name="message" form="message-form" rows="8" x-model="message"
                        placeholder="Rédigez votre message au fournisseur..."
                        class="block w-full border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 resize-none p-0"></textarea>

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
                        }" class="mt-2">
                        <div x-show="files.length > 0" x-cloak class="flex flex-wrap gap-2 mb-3">
                            <template x-for="(file, index) in files" :key="file.name + file.size">
                                <span :title="file.name"
                                    class="inline-flex items-center gap-2 max-w-[260px] pl-3 pr-2 py-1.5 rounded-md bg-gray-100 dark:bg-gray-700 text-xs">
                                    <span class="truncate font-semibold text-brand-700 dark:text-brand-300"
                                        x-text="file.name"></span>
                                    <span class="shrink-0 text-gray-500 dark:text-gray-400"
                                        x-text="'(' + Math.round(file.size / 1024) + ' Ko)'"></span>
                                    <button type="button" @click="removeFile(index)" aria-label="Retirer ce fichier"
                                        class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                        <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </span>
                            </template>
                        </div>

                        <div
                            class="flex items-center justify-between pt-3 border-t border-gray-100 dark:border-gray-700">
                            <div class="flex items-center gap-2">
                                <x-primary-button form="message-form">Envoyer le mail</x-primary-button>
                                <label for="file" aria-label="Joindre un ou plusieurs fichiers"
                                    class="inline-flex items-center justify-center h-9 w-9 rounded-full text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer">
                                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 10-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                    </svg>
                                </label>
                                <input type="file" id="file" name="attachments[]" form="message-form" multiple
                                    x-ref="fileInput" @change="addFiles($event)" class="sr-only">
                            </div>
                            <a href="{{ route('reconciliation.index', ['request_id' => $line->request_id]) }}"
                                class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                                Annuler
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <p class="text-sm text-gray-500 dark:text-gray-400">
                Fournisseur concerné : <strong
                    class="text-gray-700 dark:text-gray-300">{{ $line->request->supplier->unified_name }}</strong>
                - un lien sécurisé permettant de répondre sera automatiquement ajouté à votre message.
            </p>

            <form id="message-form" method="POST" action="{{ route('reconciliation.message.send', $line) }}"
                enctype="multipart/form-data">
                @csrf
            </form>

        </div>
    </div>
</x-app-layout>