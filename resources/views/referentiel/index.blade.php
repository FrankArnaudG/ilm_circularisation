<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-2" x-data="{ open: false }">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Référentiel
            </h2>

            <button type="button" @click="open = !open" @click.outside="open = false"
                aria-label="Qu'est-ce que cet écran ?"
                class="relative inline-flex h-5 w-5 items-center justify-center rounded-full bg-brand-100 text-brand-700 text-xs font-bold hover:bg-brand-200 dark:bg-brand-900 dark:text-brand-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                i

                <div x-show="open" x-cloak
                    class="absolute left-0 top-7 z-10 w-80 rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 text-left text-sm font-normal text-gray-700 dark:text-gray-300 shadow-lg">
                    <p class="mb-2">
                        Les <strong>entités</strong> sont les sociétés du groupe pour lesquelles on
                        circularise. Les <strong>fournisseurs</strong> sont les tiers interrogés,
                        avec un contact principal (obligatoire) qui recevra l'invitation.
                    </p>
                </div>
            </button>
        </div>
    </x-slot>

    <div class="py-12" x-data="{ refTab: localStorage.getItem('referentielRefTab') || 'entities' }"
        x-init="$watch('refTab', value => localStorage.setItem('referentielRefTab', value))">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-8">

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

            <div class="flex gap-2">
                <button type="button" @click="refTab = 'entities'"
                    :class="refTab === 'entities' ? 'bg-brand-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                    class="px-4 py-2 rounded-full text-sm font-medium transition">
                    Entités
                </button>
                <button type="button" @click="refTab = 'suppliers'"
                    :class="refTab === 'suppliers' ? 'bg-brand-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                    class="px-4 py-2 rounded-full text-sm font-medium transition">
                    Fournisseurs
                </button>
                <button type="button" @click="refTab = 'team'"
                    :class="refTab === 'team' ? 'bg-brand-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                    class="px-4 py-2 rounded-full text-sm font-medium transition">
                    Équipe (Cc par défaut)
                </button>
            </div>

            <!-- Entités -->
            <div x-show="refTab === 'entities'" class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg"
                x-data="{ showEditEntity: false, editEntity: { id: null, name: '' } }">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Entités</h3>

                    <form method="POST" action="{{ route('referentiel.entities.store') }}" class="flex flex-wrap items-end gap-3">
                        @csrf

                        <div>
                            <x-input-label for="entity_name" value="Nom" />
                            <x-text-input id="entity_name" name="name" type="text" class="mt-1 block w-48" placeholder="ECOGWADA" required />
                        </div>

                        <x-primary-button>Ajouter l'entité</x-primary-button>
                    </form>
                </div>

                @if ($entities->isEmpty())
                    <p class="p-6 text-sm text-gray-500 dark:text-gray-400">Aucune entité pour l'instant.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/40">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nom</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($entities as $entity)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $entity->name }}</td>
                                    <td class="px-4 py-3 text-sm text-right whitespace-nowrap">
                                        <button type="button"
                                            @click="showEditEntity = true; editEntity = { id: {{ $entity->id }}, name: {{ Illuminate\Support\Js::from($entity->name) }} }"
                                            class="text-brand-600 hover:text-brand-700 underline text-xs font-medium mr-3">
                                            Modifier
                                        </button>
                                        <form method="POST" action="{{ route('referentiel.entities.destroy', $entity) }}" class="inline"
                                            onsubmit="return confirm('Supprimer l\'entité « {{ $entity->name }} » ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-status-danger hover:underline text-xs font-medium">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                <!-- Modale d'édition d'une entité -->
                <div x-show="showEditEntity" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 px-4">
                    <div @click.outside="showEditEntity = false" class="w-full max-w-md bg-white dark:bg-gray-800 rounded-lg shadow-xl p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Modifier l'entité</h3>

                        <form :action="'/referentiel/entites/' + editEntity.id" method="POST" class="space-y-4">
                            @csrf
                            @method('PUT')

                            <div>
                                <x-input-label value="Nom" />
                                <input type="text" name="name" x-model="editEntity.name" required
                                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:border-brand-500 focus:ring-brand-500" />
                            </div>

                            <div class="flex items-center gap-4">
                                <x-primary-button>Enregistrer</x-primary-button>
                                <button type="button" @click="showEditEntity = false" class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Fournisseurs -->
            <div x-show="refTab === 'suppliers'" x-cloak class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg"
                x-data="{
                    supplierTab: localStorage.getItem('referentielSupplierTab') || 'manual', supplierSearch: '', showEditSupplier: false, newAttachEntityId: '', newSecondaryEmail: '',
                    editSupplier: { id: null, unified_name: '', siret: '', primary_email: '', secondary_emails: [], attachments: [] },
                    siretCheck: { loading: false, result: null },
                    siretCheckTimer: null,
                    checkSiret() {
                        clearTimeout(this.siretCheckTimer);
                        const value = (this.editSupplier.siret || '').trim();
                        this.siretCheck = { loading: false, result: null };
                        if (value.length !== 14) return;
                        this.siretCheckTimer = setTimeout(() => {
                            this.siretCheck.loading = true;
                            const params = new URLSearchParams({ siret: value, supplier_id: this.editSupplier.id ?? '' });
                            fetch('{{ route('referentiel.suppliers.siret-check') }}?' + params.toString())
                                .then((r) => r.json())
                                .then((data) => { this.siretCheck = { loading: false, result: data }; })
                                .catch(() => { this.siretCheck = { loading: false, result: null }; });
                        }, 500);
                    },
                    nameCheck: { loading: false, result: null },
                    nameCheckTimer: null,
                    checkUnifiedName() {
                        clearTimeout(this.nameCheckTimer);
                        const value = (this.editSupplier.unified_name || '').trim();
                        this.nameCheck = { loading: false, result: null };
                        if (value === '') return;
                        this.nameCheckTimer = setTimeout(() => {
                            this.nameCheck.loading = true;
                            const params = new URLSearchParams({ unified_name: value, supplier_id: this.editSupplier.id ?? '' });
                            fetch('{{ route('referentiel.suppliers.name-check') }}?' + params.toString())
                                .then((r) => r.json())
                                .then((data) => { this.nameCheck = { loading: false, result: data }; })
                                .catch(() => { this.nameCheck = { loading: false, result: null }; });
                        }, 500);
                    },
                    emailLooksValid(value) {
                        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test((value || '').trim());
                    },
                    isValidSiretFormat(value) {
                        return /^\d{14}$/.test((value || '').trim());
                    },
                    isValidSiretChecksum(value) {
                        const siret = (value || '').trim();
                        if (!this.isValidSiretFormat(siret)) return false;
                        if (siret.startsWith('356000000')) return true; // La Poste : exception documentée (voir App\Support\Siret)

                        let sum = 0;
                        const digits = siret.split('').reverse();
                        digits.forEach((d, i) => {
                            let n = parseInt(d, 10);
                            if (i % 2 === 1) {
                                n *= 2;
                                if (n > 9) n -= 9;
                            }
                            sum += n;
                        });

                        return sum % 10 === 0;
                    },
                    canSubmitSupplierForm() {
                        // N'exige jamais qu'un appel réseau ait abouti pour
                        // s'activer (sinon un bouton bloqué sans message si la
                        // requête échoue) : le format/la clé Luhn sont
                        // recalculés localement ; seule l'unicité (nom, SIRET)
                        // dépend d'une réponse déjà reçue, et reste permissive
                        // tant qu'elle n'a rien renvoyé d'explicitement négatif.
                        const nameOk = this.editSupplier.unified_name.trim() !== '' && !(this.nameCheck.result && !this.nameCheck.result.available);
                        const emailOk = this.emailLooksValid(this.editSupplier.primary_email);
                        const siretValue = (this.editSupplier.siret || '').trim();
                        const siretOk = siretValue === ''
                            || (this.isValidSiretFormat(siretValue) && this.isValidSiretChecksum(siretValue) && !(this.siretCheck.result && this.siretCheck.result.already_used));

                        return nameOk && emailOk && siretOk;
                    },
                }"
                x-init="$watch('supplierTab', value => localStorage.setItem('referentielSupplierTab', value)); $watch('editSupplier.siret', () => checkSiret()); $watch('editSupplier.unified_name', () => checkUnifiedName())">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Fournisseurs</h3>

                    <div class="flex gap-2 mb-4">
                        <button type="button" @click="supplierTab = 'manual'"
                            :class="supplierTab === 'manual' ? 'bg-brand-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                            class="px-3 py-1.5 rounded-full text-xs font-medium transition">
                            Créer manuellement
                        </button>
                        <button type="button" @click="supplierTab = 'import'"
                            :class="supplierTab === 'import' ? 'bg-brand-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                            class="px-3 py-1.5 rounded-full text-xs font-medium transition">
                            Importer un fichier
                        </button>
                    </div>

                    <form x-show="supplierTab === 'manual'" method="POST" action="{{ route('referentiel.suppliers.store') }}" class="flex flex-wrap items-end gap-3">
                        @csrf

                        <div>
                            <x-input-label for="unified_name" value="Nom unifié" />
                            <x-text-input id="unified_name" name="unified_name" type="text" class="mt-1 block w-48" placeholder="MCI" required />
                        </div>

                        <div>
                            <x-input-label for="primary_email" value="Contact principal" />
                            <x-text-input id="primary_email" name="primary_email" type="email" class="mt-1 block w-64" placeholder="contact@fournisseur.example" required />
                        </div>

                        <x-primary-button>Ajouter le fournisseur</x-primary-button>
                    </form>

                    <form x-show="supplierTab === 'import'" x-cloak method="POST" action="{{ route('referentiel.suppliers.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
                        @csrf

                        <div>
                            <x-input-label for="supplier_file" value="Fichier référentiel (.xlsx)" />
                            <p class="mt-1 mb-2 text-xs text-gray-500 dark:text-gray-400">
                                Colonnes attendues : « Société », « supplier name », « Contact email »
                                (ex. « Liste Frs Email Circularisation.xlsx »). Les lignes sans e-mail de
                                contact sont ignorées, les entités manquantes sont créées automatiquement.
                            </p>
                            <input id="supplier_file" name="file" type="file" accept=".xlsx,.xls" required
                                class="block w-80 text-sm text-gray-700 dark:text-gray-300 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-brand-50 file:text-brand-700 dark:file:bg-brand-900 dark:file:text-brand-200" />
                        </div>

                        <x-primary-button>Importer</x-primary-button>
                    </form>
                </div>

                @if ($suppliers->isEmpty())
                    <p class="p-6 text-sm text-gray-500 dark:text-gray-400">Aucun fournisseur pour l'instant.</p>
                @else
                    <div class="px-6 pb-4">
                        <input type="search" x-model="supplierSearch" placeholder="Rechercher un fournisseur…"
                            class="block w-full max-w-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/40">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Société</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">supplier name</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">supplier siret</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact email</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">E-mails en copie</th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($suppliers as $supplier)
                                    @php
                                        $primary = $supplier->contacts->firstWhere('role', 'primary');
                                        $secondaryEmails = $supplier->contacts->where('role', 'secondary')->pluck('email')->values();
                                        $attachedEntityNames = $supplier->accountMappings->pluck('entity.name')->filter()->unique()->sort()->values();
                                    @endphp
                                    <tr x-show="supplierSearch === '' || {{ Illuminate\Support\Js::from(mb_strtolower($supplier->unified_name.' '.$attachedEntityNames->implode(' ').' '.($primary?->email ?? ''))) }}.includes(supplierSearch.toLowerCase())">
                                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                            {{ $attachedEntityNames->isEmpty() ? '—' : $attachedEntityNames->implode(', ') }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $supplier->unified_name }}</td>
                                        <td class="px-4 py-3 text-sm font-mono text-gray-700 dark:text-gray-300">{{ $supplier->siret ?? '—' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $primary?->email ?? '—' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                            {{ $secondaryEmails->isEmpty() ? '—' : $secondaryEmails->implode(', ') }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-right whitespace-nowrap">
                                            <button type="button"
                                                @click="showEditSupplier = true; newAttachEntityId = ''; newSecondaryEmail = ''; editSupplier = {
                                                    id: {{ $supplier->id }},
                                                    unified_name: {{ Illuminate\Support\Js::from($supplier->unified_name) }},
                                                    siret: {{ Illuminate\Support\Js::from($supplier->siret ?? '') }},
                                                    primary_email: {{ Illuminate\Support\Js::from($primary?->email ?? '') }},
                                                    secondary_emails: {{ Illuminate\Support\Js::from($secondaryEmails) }},
                                                    attachments: {{ Illuminate\Support\Js::from($supplier->accountMappings->pluck('entity.name', 'entity_id')->map(fn ($name, $entityId) => ['entity_id' => $entityId, 'entity_name' => $name ?? '?'])->values()) }},
                                                }"
                                                class="text-brand-600 hover:text-brand-700 underline text-xs font-medium mr-3">
                                                Modifier
                                            </button>
                                            <form method="POST" action="{{ route('referentiel.suppliers.destroy', $supplier) }}" class="inline"
                                                onsubmit="return confirm('Supprimer le fournisseur « {{ $supplier->unified_name }} » ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-status-danger hover:underline text-xs font-medium">Supprimer</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <!-- Modale d'édition d'un fournisseur -->
                <div x-show="showEditSupplier" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 px-4 py-8 overflow-y-auto">
                    <div @click.outside="showEditSupplier = false" class="w-full max-w-2xl bg-white dark:bg-gray-800 rounded-lg shadow-xl p-6 max-h-full overflow-y-auto">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Modifier le fournisseur</h3>

                        <div>
                            <x-input-label value="supplier name" />
                            <input type="text" name="unified_name" x-model="editSupplier.unified_name" form="supplierUpdateForm" required
                                class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:border-brand-500 focus:ring-brand-500" />

                            <template x-if="editSupplier.unified_name.trim() === ''">
                                <p class="mt-1 text-xs text-status-danger">Le nom unifié est obligatoire.</p>
                            </template>
                            <template x-if="nameCheck.loading">
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Vérification du nom…</p>
                            </template>
                            <template x-if="!nameCheck.loading && nameCheck.result && !nameCheck.result.available">
                                <p class="mt-1 text-xs text-status-danger">Ce nom est déjà utilisé par un autre fournisseur.</p>
                            </template>
                        </div>

                        <div class="border-t border-gray-100 dark:border-gray-700 pt-4 mt-4">
                            <x-input-label value="Entité (Société)" />

                            <div class="flex flex-wrap gap-2 my-2">
                                <template x-for="(item, index) in editSupplier.attachments" :key="item.entity_id">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 dark:bg-brand-900/40 text-brand-700 dark:text-brand-200 pl-3 pr-2 py-1 text-sm">
                                        <span x-text="item.entity_name"></span>
                                        <button type="button" @click="editSupplier.attachments.splice(index, 1)"
                                            aria-label="Retirer" class="text-brand-500 hover:text-brand-700 dark:hover:text-brand-100 leading-none">
                                            &times;
                                        </button>
                                        <input type="hidden" name="entity_ids[]" :value="item.entity_id" form="supplierUpdateForm" />
                                    </span>
                                </template>
                                <span x-show="editSupplier.attachments.length === 0" class="text-xs text-gray-400">Aucune société rattachée.</span>
                            </div>

                            <select x-model="newAttachEntityId"
                                @change="if (newAttachEntityId && !editSupplier.attachments.some(a => a.entity_id == newAttachEntityId)) { editSupplier.attachments.push({ entity_id: parseInt(newAttachEntityId), entity_name: $event.target.selectedOptions[0].text }); } newAttachEntityId = ''"
                                class="mt-1 block w-48 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                <option value="">+ Ajouter une société…</option>
                                @foreach ($entities as $entity)
                                    <option value="{{ $entity->id }}">{{ $entity->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <form id="supplierUpdateForm" :action="'/referentiel/fournisseurs/' + editSupplier.id" method="POST" class="space-y-4 border-t border-gray-100 dark:border-gray-700 pt-4 mt-4">
                            @csrf
                            @method('PUT')

                            <div>
                                <x-input-label value="SIRET" />
                                <input type="text" name="siret" x-model="editSupplier.siret" maxlength="14" inputmode="numeric"
                                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:border-brand-500 focus:ring-brand-500" />

                                <!-- Format/clé de contrôle calculés localement : affichés instantanément,
                                     sans attendre une réponse réseau (qui peut échouer). -->
                                <template x-if="editSupplier.siret.trim() !== '' && !isValidSiretFormat(editSupplier.siret)">
                                    <p class="mt-1 text-xs text-status-danger">Le SIRET doit comporter exactement 14 chiffres.</p>
                                </template>
                                <template x-if="editSupplier.siret.trim() !== '' && isValidSiretFormat(editSupplier.siret) && !isValidSiretChecksum(editSupplier.siret)">
                                    <p class="mt-1 text-xs text-status-danger">Clé de contrôle invalide : ce SIRET est probablement erroné.</p>
                                </template>

                                <!-- Unicité + existence réelle : dépendent d'un appel réseau, donc jamais
                                     utilisés pour bloquer la saisie si ce dernier échoue ou tarde. -->
                                <template x-if="isValidSiretChecksum(editSupplier.siret) && siretCheck.loading">
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Vérification du SIRET…</p>
                                </template>
                                <template x-if="isValidSiretChecksum(editSupplier.siret) && !siretCheck.loading && siretCheck.result && siretCheck.result.already_used">
                                    <p class="mt-1 text-xs text-status-danger">Ce SIRET est déjà utilisé par un autre fournisseur.</p>
                                </template>
                                <template x-if="isValidSiretChecksum(editSupplier.siret) && !siretCheck.loading && siretCheck.result && !siretCheck.result.already_used && siretCheck.result.insee_checked && siretCheck.result.insee_exists">
                                    <p class="mt-1 text-xs text-status-success">
                                        SIRET vérifié <span x-text="siretCheck.result.insee_company_name ? '(' + siretCheck.result.insee_company_name + ')' : ''"></span>
                                    </p>
                                </template>
                                <template x-if="isValidSiretChecksum(editSupplier.siret) && !siretCheck.loading && siretCheck.result && !siretCheck.result.already_used && siretCheck.result.insee_checked && !siretCheck.result.insee_exists">
                                    <p class="mt-1 text-xs text-status-warning">Introuvable dans la base publique des entreprises : vérifie la saisie.</p>
                                </template>
                                <template x-if="isValidSiretChecksum(editSupplier.siret) && !siretCheck.loading && siretCheck.result && !siretCheck.result.already_used && !siretCheck.result.insee_checked">
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Impossible de vérifier ce SIRET pour le moment (service indisponible).</p>
                                </template>
                            </div>

                            <div class="border-t border-gray-100 dark:border-gray-700 pt-4">
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Contact principal</p>

                                <div>
                                    <x-input-label value="E-mail du contact principal" />
                                    <input type="email" name="primary_email" x-model="editSupplier.primary_email" required
                                        class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:border-brand-500 focus:ring-brand-500" />

                                    <template x-if="editSupplier.primary_email.trim() === ''">
                                        <p class="mt-1 text-xs text-status-danger">L'e-mail du contact principal est obligatoire.</p>
                                    </template>
                                    <template x-if="editSupplier.primary_email.trim() !== '' && !emailLooksValid(editSupplier.primary_email)">
                                        <p class="mt-1 text-xs text-status-danger">Adresse e-mail invalide.</p>
                                    </template>
                                </div>

                                <div class="mt-4">
                                    <x-input-label value="E-mails secondaires (mis en copie à l'envoi)" />

                                    <div class="flex flex-wrap gap-2 my-2">
                                        <template x-for="(email, index) in editSupplier.secondary_emails" :key="index">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 pl-3 pr-2 py-1 text-sm">
                                                <span x-text="email"></span>
                                                <button type="button" @click="editSupplier.secondary_emails.splice(index, 1)"
                                                    aria-label="Retirer" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-100 leading-none">
                                                    &times;
                                                </button>
                                                <input type="hidden" name="secondary_emails[]" :value="email" form="supplierUpdateForm" />
                                            </span>
                                        </template>
                                        <span x-show="editSupplier.secondary_emails.length === 0" class="text-xs text-gray-400">Aucun e-mail secondaire.</span>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <input type="email" x-model="newSecondaryEmail" placeholder="autre@fournisseur.example"
                                            @keydown.enter.prevent="if (emailLooksValid(newSecondaryEmail) && !editSupplier.secondary_emails.includes(newSecondaryEmail.trim())) { editSupplier.secondary_emails.push(newSecondaryEmail.trim()); newSecondaryEmail = ''; }"
                                            class="block w-64 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm" />
                                        <button type="button"
                                            @click="if (emailLooksValid(newSecondaryEmail) && !editSupplier.secondary_emails.includes(newSecondaryEmail.trim())) { editSupplier.secondary_emails.push(newSecondaryEmail.trim()); newSecondaryEmail = ''; }"
                                            class="text-xs font-medium text-brand-600 hover:text-brand-700 whitespace-nowrap">
                                            + Ajouter
                                        </button>
                                    </div>
                                    <template x-if="newSecondaryEmail.trim() !== '' && !emailLooksValid(newSecondaryEmail)">
                                        <p class="mt-1 text-xs text-status-danger">Adresse e-mail invalide.</p>
                                    </template>
                                </div>
                            </div>

                            <div class="flex items-center gap-4">
                                <x-primary-button x-bind:disabled="!canSubmitSupplierForm()" x-bind:class="{ 'opacity-50 cursor-not-allowed': !canSubmitSupplierForm() }">Enregistrer</x-primary-button>
                                <button type="button" @click="showEditSupplier = false" class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Équipe (Cc par défaut) -->
            <div x-show="refTab === 'team'" class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">Équipe (Cc par défaut)</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                        Ces e-mails (collègues internes, pas des fournisseurs) sont repris
                        automatiquement en copie à chaque envoi de campagne et à chaque
                        relance. Ils restent modifiables, voire supprimables, juste pour un
                        envoi donné, sans modifier cette liste.
                    </p>

                    <form method="POST" action="{{ route('referentiel.default-cc-emails.store') }}" class="flex items-end gap-3 mb-6">
                        @csrf
                        <div class="flex-1 max-w-sm">
                            <x-input-label for="new_default_cc_email" value="Ajouter un e-mail" />
                            <x-text-input id="new_default_cc_email" name="email" type="email" class="mt-1 block w-full" required />
                        </div>
                        <x-primary-button>Ajouter</x-primary-button>
                    </form>

                    @if ($defaultCcEmails->isEmpty())
                        <p class="text-sm text-gray-500 dark:text-gray-400">Aucun e-mail en copie par défaut pour l'instant.</p>
                    @else
                        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($defaultCcEmails as $defaultCcEmail)
                                <li class="flex items-center justify-between py-2 text-sm">
                                    <span class="text-gray-700 dark:text-gray-300">{{ $defaultCcEmail->email }}</span>
                                    <form method="POST" action="{{ route('referentiel.default-cc-emails.destroy', $defaultCcEmail) }}"
                                        onsubmit="return confirm('Retirer cet e-mail de la liste des Cc par défaut ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-status-danger hover:underline text-xs font-medium">Retirer</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
