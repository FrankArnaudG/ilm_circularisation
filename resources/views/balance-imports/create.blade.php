<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Balances fournisseurs
        </h2>
    </x-slot>

    <div class="py-12" x-data="{ successOpen: {{ session('status') ? 'true' : 'false' }} }">

        <div x-show="successOpen" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-md w-full p-6"
                @click.outside="successOpen = false">
                <div class="flex items-start gap-3">
                    <div class="flex-shrink-0 rounded-full bg-green-100 dark:bg-green-900/40 p-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-status-success" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Succès</h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ session('status') }}</p>
                    </div>
                </div>
                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" @click="successOpen = false"
                        class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        Fermer
                    </button>
                    <a href="{{ route('campaigns.create', array_filter(['line_id' => session('created_line_id')])) }}"
                        class="inline-flex items-center px-4 py-2 bg-brand-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        Lancer la campagne
                    </a>
                </div>
            </div>
        </div>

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

            @php
                // Les erreurs du formulaire de dépôt de fichier ramènent sur
                // cet onglet plutôt que sur la saisie manuelle (sinon
                // l'utilisateur ne verrait jamais pourquoi son import a
                // échoué).
                $initialMode = $errors->has('file') ? 'file' : 'manual';
            @endphp
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg"
                x-data="{ supplierEntityMap: {{ Illuminate\Support\Js::from($supplierEntityOptions) }}, mode: {{ Illuminate\Support\Js::from($initialMode) }} }">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Ajoute une ligne de balance</h3>
                </div>

                <div class="px-6 pt-4 border-b border-gray-100 dark:border-gray-700">
                    <nav class="-mb-px flex gap-6">
                        <button type="button" @click="mode = 'manual'"
                            :class="mode === 'manual' ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                            class="whitespace-nowrap border-b-2 pb-3 text-sm font-medium">
                            Saisie manuelle
                        </button>
                        <button type="button" @click="mode = 'file'"
                            :class="mode === 'file' ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                            class="whitespace-nowrap border-b-2 pb-3 text-sm font-medium">
                            Importer un fichier
                        </button>
                        <button type="button" @click="mode = 'multi'"
                            :class="mode === 'multi' ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                            class="whitespace-nowrap border-b-2 pb-3 text-sm font-medium">
                            Importer plusieurs fournisseurs
                        </button>
                    </nav>
                </div>

                <div class="p-6 text-gray-900 dark:text-gray-100" x-show="mode === 'manual'" x-cloak>

                    @if ($entities->isEmpty())
                        <p class="text-sm text-status-warning mb-4">
                            Aucune entité n'est encore enregistrée dans le référentiel. Crée au
                            moins une entité avant de créer une ligne manuellement.
                        </p>
                    @endif

                    @php
                        $oldSupplier = old('supplier_id') ? $suppliers->firstWhere('id', (int) old('supplier_id')) : null;
                    @endphp

                    <form method="POST" action="{{ route('balances.manual.store') }}" class="space-y-6" x-data="{
                            manualSupplierId: {{ Illuminate\Support\Js::from(old('supplier_id') ? (string) old('supplier_id') : '') }},
                            supplierSearch: {{ Illuminate\Support\Js::from($oldSupplier->unified_name ?? '') }},
                            supplierOpen: false,
                            supplierOptions: {{ Illuminate\Support\Js::from($suppliers->map(fn($supplier) => ['id' => (string) $supplier->id, 'name' => $supplier->unified_name])->values()) }},
                            get filteredSuppliers() {
                                const query = this.supplierSearch.toLowerCase();
                                return query === '' ? this.supplierOptions : this.supplierOptions.filter(option => option.name.toLowerCase().includes(query));
                            },
                            selectSupplier(option) {
                                this.manualSupplierId = option.id;
                                this.supplierSearch = option.name;
                                this.supplierOpen = false;
                            },
                        }">
                        @csrf

                        <div class="relative" @click.outside="supplierOpen = false">
                            <x-input-label for="manual_supplier_search" value="Fournisseur" />
                            <input type="text" id="manual_supplier_search" autocomplete="off" x-model="supplierSearch"
                                @focus="supplierOpen = true" @input="supplierOpen = true; manualSupplierId = ''"
                                placeholder="Rechercher un fournisseur…"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500" />
                            <input type="hidden" name="supplier_id" :value="manualSupplierId">

                            <ul x-show="supplierOpen" x-cloak
                                class="absolute z-10 mt-1 max-h-60 w-full overflow-auto rounded-md bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-lg text-sm">
                                <template x-for="option in filteredSuppliers" :key="option.id">
                                    <li @click="selectSupplier(option)" x-text="option.name"
                                        class="px-3 py-2 cursor-pointer text-gray-700 dark:text-gray-300 hover:bg-brand-50 dark:hover:bg-gray-700">
                                    </li>
                                </template>
                                <li x-show="filteredSuppliers.length === 0" class="px-3 py-2 text-gray-500">
                                    Aucun fournisseur trouvé.
                                </li>
                            </ul>
                        </div>

                        <p x-show="manualSupplierId && (supplierEntityMap[manualSupplierId] || []).length === 1" x-cloak
                            class="-mt-6 pt-1 text-xs text-gray-500 dark:text-gray-400">
                            Fournisseur de l'entreprise : <span class="font-medium text-brand-600 dark:text-brand-400"
                                x-text="(supplierEntityMap[manualSupplierId] || [])[0]?.name"></span>
                        </p>

                        <template x-if="(supplierEntityMap[manualSupplierId] || []).length > 1">
                            <div>
                                <x-input-label for="manual_entity_id" value="Société" />
                                <select id="manual_entity_id" name="entity_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    <option value="">— Choisir une société —</option>
                                    <template x-for="option in (supplierEntityMap[manualSupplierId] || [])"
                                        :key="option.id">
                                        <option :value="option.id" x-text="option.name"></option>
                                    </template>
                                </select>
                            </div>
                        </template>

                        <p x-show="manualSupplierId && (supplierEntityMap[manualSupplierId] || []).length === 0" x-cloak
                            class="text-sm text-status-warning">
                            Ce fournisseur n'est rattaché à aucune société. Rattache-le d'abord depuis le Référentiel.
                        </p>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="manual_period_start" value="Période de début" />
                                <div class="relative mt-1">
                                    <x-text-input id="manual_period_start" name="period_start" type="text"
                                        inputmode="numeric" maxlength="10" placeholder="jj/mm/aaaa"
                                        pattern="\d{2}/\d{2}/\d{4}" oninput="maskFrenchDate(event)"
                                        class="block w-full pr-10"
                                        value="{{ old('period_start', $defaultPeriodStart) }}" required />
                                    <button type="button"
                                        onclick="syncDatePicker('manual_period_start', 'manual_period_start_picker')"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-brand-600">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                        </svg>
                                    </button>
                                    <input type="date" id="manual_period_start_picker" class="sr-only" tabindex="-1"
                                        onchange="applyPickedDate(event, 'manual_period_start')">
                                </div>
                            </div>
                            <div>
                                <x-input-label for="manual_period_end" value="Période de fin" />
                                <div class="relative mt-1">
                                    <x-text-input id="manual_period_end" name="period_end" type="text"
                                        inputmode="numeric" maxlength="10" placeholder="jj/mm/aaaa"
                                        pattern="\d{2}/\d{2}/\d{4}" oninput="maskFrenchDate(event)"
                                        class="block w-full pr-10" value="{{ old('period_end', $defaultPeriodEnd) }}"
                                        required />
                                    <button type="button"
                                        onclick="syncDatePicker('manual_period_end', 'manual_period_end_picker')"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-brand-600">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                        </svg>
                                    </button>
                                    <input type="date" id="manual_period_end_picker" class="sr-only" tabindex="-1"
                                        onchange="applyPickedDate(event, 'manual_period_end')">
                                </div>
                            </div>
                        </div>


                        <div>
                            <x-input-label for="manual_signed_balance" value="Montant total (€)" />
                            <x-text-input id="manual_signed_balance" name="signed_balance" type="text"
                                class="mt-1 block w-full" placeholder="1 200,50" required />

                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button>Créer la ligne</x-primary-button>
                        </div>
                    </form>

                </div>

                <div class="p-6 text-gray-900 dark:text-gray-100" x-show="mode === 'file'" x-cloak>

                    @if ($entities->isEmpty())
                        <p class="text-sm text-status-warning mb-4">
                            Aucune entité n'est encore enregistrée dans le référentiel. Crée au
                            moins une entité avant d'importer un fichier.
                        </p>
                    @endif

                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                        Dépose un fichier CSV ou Excel au format d'export comptable habituel
                        (Compte ; Libellé ; Débiteur ; Créditeur ; Débiteur N-1 ; Créditeur N-1).
                        Les comptes non reconnus sont placés dans la file « à affecter ».
                    </p>

                    <form method="POST" action="{{ route('balances.import.store') }}" enctype="multipart/form-data"
                        class="space-y-6">
                        @csrf

                        <div>
                            <x-input-label for="import_entity_id" value="Entité" />
                            <select id="import_entity_id" name="entity_id" required
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                <option value="">— Choisir une entité —</option>
                                @foreach ($entities as $entity)
                                    <option value="{{ $entity->id }}" @selected((int) old('entity_id') === $entity->id)>
                                        {{ $entity->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="import_period_start" value="Période de début" />
                                <div class="relative mt-1">
                                    <x-text-input id="import_period_start" name="period_start" type="text"
                                        inputmode="numeric" maxlength="10" placeholder="jj/mm/aaaa"
                                        pattern="\d{2}/\d{2}/\d{4}" oninput="maskFrenchDate(event)"
                                        class="block w-full pr-10"
                                        value="{{ old('period_start', $defaultPeriodStart) }}" required />
                                    <button type="button"
                                        onclick="syncDatePicker('import_period_start', 'import_period_start_picker')"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-brand-600">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                        </svg>
                                    </button>
                                    <input type="date" id="import_period_start_picker" class="sr-only" tabindex="-1"
                                        onchange="applyPickedDate(event, 'import_period_start')">
                                </div>
                            </div>
                            <div>
                                <x-input-label for="import_period_end" value="Période de fin" />
                                <div class="relative mt-1">
                                    <x-text-input id="import_period_end" name="period_end" type="text"
                                        inputmode="numeric" maxlength="10" placeholder="jj/mm/aaaa"
                                        pattern="\d{2}/\d{2}/\d{4}" oninput="maskFrenchDate(event)"
                                        class="block w-full pr-10" value="{{ old('period_end', $defaultPeriodEnd) }}"
                                        required />
                                    <button type="button"
                                        onclick="syncDatePicker('import_period_end', 'import_period_end_picker')"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-brand-600">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                        </svg>
                                    </button>
                                    <input type="date" id="import_period_end_picker" class="sr-only" tabindex="-1"
                                        onchange="applyPickedDate(event, 'import_period_end')">
                                </div>
                            </div>
                        </div>

                        <div>
                            <x-input-label for="import_file" value="Fichier (CSV ou Excel)" />
                            <input id="import_file" name="file" type="file" accept=".csv,.txt,.xlsx,.xls" required
                                class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-300 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:uppercase file:tracking-widest file:bg-brand-50 dark:file:bg-brand-900/40 file:text-brand-700 dark:file:text-brand-300 hover:file:bg-brand-100" />
                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button>Importer le fichier</x-primary-button>
                        </div>
                    </form>

                </div>

                <div class="p-6 text-gray-900 dark:text-gray-100" x-show="mode === 'multi'" x-cloak>

                    @if ($entities->isEmpty())
                        <p class="text-sm text-status-warning mb-4">
                            Aucune entité n'est encore enregistrée dans le référentiel. Crée au
                            moins une entité avant d'importer un fichier.
                        </p>
                    @endif

                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                        Dépose un fichier CSV ou Excel représentant plusieurs fournisseurs (même
                        format que « Importer un fichier », avec en plus une colonne SIRET
                        optionnelle). Un écran d'aperçu s'affichera ensuite pour rattacher chaque
                        ligne à un fournisseur (automatiquement par SIRET, sinon à toi de créer,
                        choisir ou retirer la ligne) — impossible de valider tant qu'une ligne
                        n'est pas résolue.
                    </p>

                    <form method="POST" action="{{ route('balances.import.multi.preview') }}" enctype="multipart/form-data"
                        class="space-y-6">
                        @csrf

                        <div>
                            <x-input-label for="multi_import_entity_id" value="Entité" />
                            <select id="multi_import_entity_id" name="entity_id" required
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                <option value="">— Choisir une entité —</option>
                                @foreach ($entities as $entity)
                                    <option value="{{ $entity->id }}">{{ $entity->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="multi_import_period_start" value="Période de début" />
                                <x-text-input id="multi_import_period_start" name="period_start" type="text"
                                    inputmode="numeric" maxlength="10" placeholder="jj/mm/aaaa"
                                    pattern="\d{2}/\d{2}/\d{4}" oninput="maskFrenchDate(event)"
                                    class="mt-1 block w-full" value="{{ $defaultPeriodStart }}" required />
                            </div>
                            <div>
                                <x-input-label for="multi_import_period_end" value="Période de fin" />
                                <x-text-input id="multi_import_period_end" name="period_end" type="text"
                                    inputmode="numeric" maxlength="10" placeholder="jj/mm/aaaa"
                                    pattern="\d{2}/\d{2}/\d{4}" oninput="maskFrenchDate(event)"
                                    class="mt-1 block w-full" value="{{ $defaultPeriodEnd }}" required />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="multi_import_file" value="Fichier (CSV ou Excel)" />
                            <input id="multi_import_file" name="file" type="file" accept=".csv,.txt,.xlsx,.xls" required
                                class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-300 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:uppercase file:tracking-widest file:bg-brand-50 dark:file:bg-brand-900/40 file:text-brand-700 dark:file:text-brand-300 hover:file:bg-brand-100" />
                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button>Aperçu du rapprochement</x-primary-button>
                        </div>
                    </form>

                </div>
            </div>

        </div>
    </div>

</x-app-layout>