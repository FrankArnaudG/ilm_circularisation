<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Relancer {{ $circulationRequest->supplier->unified_name }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="{
            primaryEmail: {{ \Illuminate\Support\Js::from($primaryEmail) }},
            toEmail: {{ \Illuminate\Support\Js::from($primaryEmail ?? '') }},
            subject: {{ \Illuminate\Support\Js::from($subjectSimple) }},
            message: {{ \Illuminate\Support\Js::from($messageSimple) }},
            ccEmails: {{ \Illuminate\Support\Js::from(implode(', ', $defaultCcEmails)) }},
        }">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Fenêtre de composition, calquée sur une interface d'envoi de mail -->
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/40">
                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Nouveau message</h3>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    <div class="flex items-center gap-3 px-4 py-2">
                        <span class="w-12 shrink-0 text-sm text-gray-400">À</span>
                        <input id="to_email" name="to_email" form="remind-form" type="email" x-model="toEmail"
                            placeholder="adresse@fournisseur.example"
                            class="flex-1 border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 p-0">
                    </div>
                    <div class="flex items-center gap-3 px-4 py-2">
                        <span class="w-12 shrink-0 text-sm text-gray-400">Cc</span>
                        <input id="cc_emails" name="cc_emails" form="remind-form" type="text" x-model="ccEmails"
                            placeholder="email@exemple.com, autre@exemple.com"
                            class="flex-1 border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 p-0">
                    </div>
                    <div class="flex items-center gap-3 px-4 py-2">
                        <span class="w-12 shrink-0 text-sm text-gray-400">Objet</span>
                        <input id="subject" name="subject" form="remind-form" type="text" x-model="subject"
                            class="flex-1 border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 p-0">
                    </div>
                </div>

                <div class="p-4">
                    <p class="text-sm text-gray-700 dark:text-gray-300 mb-2">Bonjour,</p>
                    <textarea id="message" name="message" form="remind-form" rows="4" x-model="message"
                        class="block w-full border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 resize-none p-0"></textarea>
                    <p class="text-sm"><a href="#" onclick="return false" class="text-brand-600">Déclarer votre solde</a></p>

                    <div
                        class="mt-4 pt-4 border-t border-dashed border-gray-200 dark:border-gray-700 text-sm text-gray-500 dark:text-gray-400 space-y-2">
                        <p>Fournisseur concerné : <strong
                                class="text-gray-700 dark:text-gray-300">{{ $circulationRequest->supplier->unified_name }}</strong></p>
                        <p>Si vous avez déjà répondu entre-temps, merci de ne pas tenir compte de ce message.</p>
                        <p>Cordialement,<br>Le Service Comptable</p>
                    </div>
                </div>
            </div>

            <form id="remind-form" method="POST" action="{{ route('campaigns.remind', $circulationRequest) }}">
                @csrf

                <div class="flex items-center gap-4">
                    <x-primary-button>Envoyer la relance</x-primary-button>
                    <a href="{{ route('campaigns.show', $circulationRequest->campaign_id) }}"
                        class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                        Annuler
                    </a>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>