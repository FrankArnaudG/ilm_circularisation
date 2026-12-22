<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Prévisualisation de la campagne
            @if ($preview->isNotEmpty())
                — {{ $preview->pluck('period_label')->unique()->implode(', ') }}
            @endif
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if ($duplicates->isNotEmpty())
                <div
                    class="rounded-md border border-status-warning/30 bg-amber-50 dark:bg-amber-900/20 px-4 py-3 text-sm text-status-warning">
                    <p class="font-medium mb-1">Demande déjà existante</p>
                    <p>
                        {{ $duplicates->pluck('supplier_name')->unique()->implode(', ') }}
                        {{ $duplicates->pluck('supplier_name')->unique()->count() > 1 ? 'ont' : 'a' }} déjà une campagne en
                        cours pour cette période.
                        Si tu confirmes l'envoi, une nouvelle demande sera quand même créée et envoyée.
                    </p>
                </div>
            @endif

            @if ($preview->isEmpty())
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-sm text-gray-600 dark:text-gray-400">
                    Aucun fournisseur avec un solde significatif pour la ou les périodes sélectionnées.
                    Vérifie qu'une balance a bien été importée.
                </div>
            @else
                @php
                    // État initial du champ « À » de chaque ligne : la valeur
                    // déjà saisie (ancienne soumission invalide) ou l'e-mail
                    // de contact principal par défaut. Servent de base
                    // réactive partagée (x-data) avec le résumé « À » de la
                    // fenêtre de composition ci-dessous, qui se met à jour
                    // automatiquement à chaque modification.
                    $initialToOverrides = $preview->mapWithKeys(fn($row) => [
                        $row['line_id'] => old("to_overrides.{$row['line_id']}", $row['primary_email'] ?? ''),
                    ])->all();
                @endphp
                <div x-data="{
                            toOverrides: {{ \Illuminate\Support\Js::from($initialToOverrides) }},
                            dueDate: {{ \Illuminate\Support\Js::from(old('due_date', '')) }},
                            cutoffDate: {{ \Illuminate\Support\Js::from($cutoff_date) }},
                            get dueDateLabel() {
                                return this.dueDate ? this.dueDate.split('-').reverse().join('/') : null;
                            },
                            get dueDateMissing() {
                                return this.dueDate === '';
                            },
                            get dueDateTooEarly() {
                                return this.dueDate !== '' && this.dueDate < this.cutoffDate;
                            },
                        }" class="space-y-6">
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg"
                        x-data="{ page: 1, perPage: 10, total: {{ $preview->count() }} }">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/40">
                                <tr>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Fournisseur</th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Entité</th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Période</th>
                                    <th
                                        class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Montant</th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        À</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($preview as $row)
                                    <tr
                                        x-show="{{ $loop->index }} >= (page - 1) * perPage && {{ $loop->index }} < page * perPage">
                                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                            {{ $row['supplier']->unified_name }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                            {{ $row['entity']->name }}</td>
                                        <td class="px-4 py-3 text-sm whitespace-nowrap text-gray-500 dark:text-gray-400">
                                            {{ $row['period_label'] }}</td>
                                        <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300">
                                            {{ \App\Support\Money::formatEuros($row['amount_cents']) }}
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            <input type="email" form="store-campaign-form"
                                                name="to_overrides[{{ $row['line_id'] }}]"
                                                x-model="toOverrides[{{ $row['line_id'] }}]"
                                                placeholder="{{ $row['primary_email'] ? '' : 'Aucun contact — saisis une adresse' }}"
                                                class="w-full min-w-[12rem] border-0 bg-transparent focus:ring-1 focus:ring-brand-500 rounded px-1 -mx-1 text-sm text-gray-900 dark:text-gray-100 placeholder:text-status-warning placeholder:text-xs">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div x-show="total > perPage" x-cloak
                            class="flex items-center justify-between gap-4 px-4 py-3 border-t border-gray-100 dark:border-gray-700 text-sm text-gray-600 dark:text-gray-400">
                            <span>
                                <span x-text="(page - 1) * perPage + 1"></span>–<span
                                    x-text="Math.min(page * perPage, total)"></span>
                                sur <span x-text="total"></span>
                            </span>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="page--" :disabled="page === 1"
                                    class="text-brand-600 hover:text-brand-700 underline font-medium disabled:text-gray-300 disabled:no-underline disabled:cursor-not-allowed dark:disabled:text-gray-600">
                                    Précédent
                                </button>
                                <span x-text="'Page ' + page + ' / ' + Math.ceil(total / perPage)"></span>
                                <button type="button" @click="page++" :disabled="page >= Math.ceil(total / perPage)"
                                    class="text-brand-600 hover:text-brand-700 underline font-medium disabled:text-gray-300 disabled:no-underline disabled:cursor-not-allowed dark:disabled:text-gray-600">
                                    Suivant
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Fenêtre de composition, calquée sur une interface d'envoi de mail -->
                    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/40">
                            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Nouveau message</h3>
                        </div>

                        <div class="divide-y divide-gray-100 dark:divide-gray-700">
                            <div class="flex items-center gap-3 px-4 py-2 text-sm">
                                <span class="w-12 shrink-0 text-gray-400">À</span>
                                <!-- Résumé en lecture seule : l'édition se fait ligne par
                                     ligne dans le tableau ci-dessus, chaque fournisseur
                                     gardant son propre e-mail et son propre lien. Se met à
                                     jour automatiquement (même x-data que les champs du
                                     tableau). -->
                                <span class="text-gray-800 dark:text-gray-200"
                                    x-text="Object.values(toOverrides).filter(email => email).join(', ') || '—'"></span>
                            </div>
                            <div class="flex items-center gap-3 px-4 py-2 text-sm">
                                <span class="w-12 shrink-0 text-gray-400">Cc</span>
                                <input id="cc_emails" name="cc_emails" form="store-campaign-form" type="text"
                                    placeholder="email@exemple.com, autre@exemple.com"
                                    class="flex-1 border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 p-0"
                                    value="{{ old('cc_emails', $defaultCcEmails->implode(', ')) }}">
                            </div>
                            <div class="flex items-center gap-3 px-4 py-2">
                                <span class="w-12 shrink-0 text-sm text-gray-400">Objet</span>
                                <input id="subject" name="subject" form="store-campaign-form" type="text"
                                    class="flex-1 border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 p-0"
                                    value="{{ old('subject', $defaultSubject) }}">
                            </div>
                            <div class="flex items-start gap-3 px-4 py-2">
                                <span class="w-12 shrink-0 text-sm text-gray-400 mt-1.5">Date limite</span>
                                <div class="flex-1">
                                    <input id="due_date" name="due_date" form="store-campaign-form" type="date"
                                        x-model="dueDate"
                                        class="border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 p-0">
                                    <p x-show="dueDateMissing" x-cloak class="mt-1 text-xs text-status-danger">
                                        La date limite de réponse est obligatoire.
                                    </p>
                                    <p x-show="dueDateTooEarly" x-cloak class="mt-1 text-xs text-status-danger">
                                        La date limite doit être postérieure ou égale à la date d'arrêté
                                        ({{ \Illuminate\Support\Carbon::parse($cutoff_date)->format('d/m/Y') }}).
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="p-4">
                            <p class="text-sm text-gray-700 dark:text-gray-300 mb-2">Bonjour,</p>
                            <textarea id="message" name="message" form="store-campaign-form" rows="4"
                                class="block w-full border-0 focus:ring-0 text-sm text-gray-900 dark:text-gray-100 dark:bg-gray-800 resize-none p-0">{{ old('message', $defaultMessage) }}</textarea>
                            <p class="text-sm"><a href="#" onclick="return false" class="text-brand-600">Déclarer votre
                                    solde</a></p>

                            <div
                                class="mt-4 pt-4 border-t border-dashed border-gray-200 dark:border-gray-700 text-sm text-gray-500 dark:text-gray-400 space-y-2">
                                <p>Fournisseur concerné : <strong
                                        class="text-gray-700 dark:text-gray-300">{{ $preview->pluck('supplier.unified_name')->unique()->implode(', ') }}</strong><br>
                                    Date limite de réponse :
                                    <strong x-show="dueDateLabel" class="text-gray-700 dark:text-gray-300"
                                        x-text="dueDateLabel"></strong>
                                    <span x-show="!dueDateLabel" class="italic">non encore renseignée</span>
                                </p>
                                <p>Nous vous remercions par avance pour votre collaboration.</p>
                                <p>Cordialement,<br>Le Service Comptable</p>
                            </div>
                        </div>
                    </div>

                    <form id="store-campaign-form" method="POST" action="{{ route('campaigns.store') }}">
                        @csrf
                        <input type="hidden" name="cutoff_date" value="{{ $cutoff_date }}">
                        @foreach ($lineIds as $lineId)
                            <input type="hidden" name="line_ids[]" value="{{ $lineId }}">
                        @endforeach

                        <div class="flex items-center gap-4">
                            <x-primary-button x-bind:disabled="dueDateMissing || dueDateTooEarly"
                                x-bind:class="{ 'opacity-50 cursor-not-allowed': dueDateMissing || dueDateTooEarly }">
                                Confirmer et envoyer
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>