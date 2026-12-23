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

                    <div x-data="{ fileName: null }" class="mt-4 pt-4 border-t border-dashed border-gray-200 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <label for="file"
                                class="shrink-0 cursor-pointer rounded-md bg-brand-50 dark:bg-brand-900/30 px-4 py-2 text-xs font-semibold text-brand-700 dark:text-brand-300 hover:bg-brand-100 dark:hover:bg-brand-900/50">
                                Joindre un fichier
                            </label>
                            <span class="text-sm text-gray-500 dark:text-gray-400"
                                x-text="fileName ?? 'Aucun fichier sélectionné'"></span>
                        </div>
                        <input type="file" id="file" name="file" form="message-form"
                            @change="fileName = $event.target.files[0]?.name ?? null" class="sr-only">
                    </div>

                    <div
                        class="mt-4 pt-4 border-t border-dashed border-gray-200 dark:border-gray-700 text-sm text-gray-500 dark:text-gray-400 space-y-2">
                        <p>Fournisseur concerné : <strong
                                class="text-gray-700 dark:text-gray-300">{{ $line->request->supplier->unified_name }}</strong></p>
                        <p>Un lien sécurisé permettant de répondre sera automatiquement ajouté à votre message.</p>
                    </div>
                </div>
            </div>

            <form id="message-form" method="POST" action="{{ route('reconciliation.message.send', $line) }}" enctype="multipart/form-data">
                @csrf

                <div class="flex items-center gap-4">
                    <x-primary-button>Envoyer le mail</x-primary-button>
                    <a href="{{ route('reconciliation.index', ['request_id' => $line->request_id]) }}"
                        class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                        Annuler
                    </a>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
