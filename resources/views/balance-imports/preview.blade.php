<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Aperçu de l'import — {{ $entity->name }}
        </h2>
    </x-slot>

    @php
        $jsRows = collect($rows)->values()->map(fn ($row, $index) => [
            'index' => $index,
            'account_code' => $row['account_code'],
            'label' => $row['label'],
            'siret' => $row['siret'],
            'amount' => \App\Support\Money::formatEuros($row['signed_balance_cents']),
            'supplierId' => $row['resolved_supplier_id'] ? (string) $row['resolved_supplier_id'] : '',
            'supplierName' => $row['resolved_supplier_name'] ?? '',
            'excluded' => false,
        ])->values();
    @endphp

    <div class="py-12" x-data="{
            rows: {{ \Illuminate\Support\Js::from($jsRows) }},
            supplierOptions: {{ \Illuminate\Support\Js::from($suppliers->map(fn ($s) => ['id' => (string) $s->id, 'name' => $s->unified_name])->values()) }},
            get allResolved() {
                return this.rows.every(r => r.excluded || r.supplierId);
            },
            get unresolvedCount() {
                return this.rows.filter(r => !r.excluded && !r.supplierId).length;
            },
        }">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if ($errors->any())
                <div class="rounded-md border border-status-danger/30 bg-red-50 dark:bg-red-900/20 px-4 py-3">
                    <ul class="list-disc list-inside text-sm text-status-danger">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Rapprochement des fournisseurs</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Rapprochés automatiquement par SIRET (ou par compte déjà connu). Pour chaque ligne restante,
                        crée le fournisseur, choisis-en un existant, ou retire la ligne — impossible de valider tant
                        qu'une ligne n'est ni rattachée ni retirée.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/40">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Compte</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Libellé</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">SIRET</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Montant</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fournisseur</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <template x-for="row in rows" :key="row.index">
                                <tr :class="row.excluded ? 'opacity-40' : ''"
                                    x-data="{
                                        changing: !row.supplierId,
                                        search: row.supplierName,
                                        open: false,
                                        creating: false,
                                        createUnifiedName: row.label,
                                        createSiret: row.siret,
                                        createEmail: '',
                                        createError: '',
                                        get filtered() {
                                            const q = this.search.toLowerCase();
                                            return q === '' ? supplierOptions : supplierOptions.filter(o => o.name.toLowerCase().includes(q));
                                        },
                                        select(option) {
                                            row.supplierId = option.id;
                                            row.supplierName = option.name;
                                            this.search = option.name;
                                            this.open = false;
                                            this.changing = false;
                                        },
                                        submitCreate() {
                                            this.createError = '';
                                            fetch('{{ route('referentiel.suppliers.store') }}', {
                                                method: 'POST',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                },
                                                body: JSON.stringify({
                                                    unified_name: this.createUnifiedName,
                                                    siret: this.createSiret,
                                                    primary_email: this.createEmail,
                                                }),
                                            }).then(async (response) => {
                                                const data = await response.json();
                                                if (! response.ok) {
                                                    this.createError = Object.values(data.errors || {}).flat().join(' ') || 'Erreur lors de la création.';
                                                    return;
                                                }
                                                this.select({ id: String(data.id), name: data.unified_name });
                                                supplierOptions.push({ id: String(data.id), name: data.unified_name });
                                                this.creating = false;
                                            });
                                        },
                                    }">
                                    <td class="px-4 py-3 text-sm font-mono text-gray-700 dark:text-gray-300" x-text="row.account_code"></td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300" x-text="row.label"></td>
                                    <td class="px-4 py-3 text-sm font-mono text-gray-700 dark:text-gray-300" x-text="row.siret || '—'"></td>
                                    <td class="px-4 py-3 text-sm text-right font-mono tabular-nums text-gray-900 dark:text-gray-100" x-text="row.amount"></td>
                                    <td class="px-4 py-3 text-sm">
                                        <template x-if="row.excluded">
                                            <span class="text-gray-400 italic">Ligne retirée</span>
                                        </template>
                                        <template x-if="!row.excluded && !changing">
                                            <span class="inline-flex items-center gap-2 text-status-success">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                                <span x-text="row.supplierName"></span>
                                                <button type="button" @click="changing = true" class="text-gray-400 hover:text-gray-600 underline text-xs">Changer</button>
                                            </span>
                                        </template>
                                        <template x-if="!row.excluded && changing">
                                            <div class="relative" @click.outside="open = false">
                                                <input type="text" x-model="search" @focus="open = true" @input="open = true; row.supplierId = ''"
                                                    placeholder="Rechercher un fournisseur…" autocomplete="off"
                                                    class="w-56 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                                                <ul x-show="open" x-cloak
                                                    class="absolute z-10 mt-1 max-h-48 w-56 overflow-auto rounded-md bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-lg text-sm">
                                                    <template x-for="option in filtered" :key="option.id">
                                                        <li @click="select(option)" x-text="option.name"
                                                            class="px-3 py-2 cursor-pointer text-gray-700 dark:text-gray-300 hover:bg-brand-50 dark:hover:bg-gray-700"></li>
                                                    </template>
                                                    <li x-show="filtered.length === 0" class="px-3 py-2 text-gray-500">Aucun fournisseur trouvé.</li>
                                                </ul>
                                            </div>
                                        </template>
                                    </td>
                                    <td class="px-4 py-3 text-sm whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-3" x-show="!row.excluded">
                                            <button type="button" @click="creating = true" class="text-brand-600 hover:text-brand-700 underline text-xs font-medium">
                                                Créer
                                            </button>
                                            <button type="button" @click="row.excluded = true" class="text-status-danger hover:underline text-xs font-medium">
                                                Retirer
                                            </button>
                                        </div>
                                        <button type="button" x-show="row.excluded" @click="row.excluded = false" class="text-brand-600 hover:underline text-xs font-medium">
                                            Rétablir
                                        </button>
                                    </td>

                                    <!-- Modale de création inline -->
                                    <td class="hidden">
                                        <div x-show="creating" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 px-4">
                                            <div @click.outside="creating = false" class="w-full max-w-sm bg-white dark:bg-gray-800 rounded-lg shadow-xl p-6 text-left">
                                                <h4 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Créer le fournisseur</h4>
                                                <div class="space-y-3">
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Nom</label>
                                                        <input type="text" x-model="createUnifiedName" class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">SIRET</label>
                                                        <input type="text" x-model="createSiret" class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm font-mono">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">E-mail de contact principal</label>
                                                        <input type="email" x-model="createEmail" class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                                                    </div>
                                                    <p x-show="createError" x-text="createError" class="text-xs text-status-danger"></p>
                                                </div>
                                                <div class="mt-5 flex justify-end gap-3">
                                                    <button type="button" @click="creating = false" class="text-xs font-semibold text-gray-500 hover:text-gray-700 uppercase tracking-widest">Annuler</button>
                                                    <button type="button" @click="submitCreate()" class="inline-flex items-center px-4 py-2 bg-brand-600 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-brand-700">Créer</button>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <form method="POST" action="{{ route('balances.import.multi.confirm') }}" class="p-6 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between gap-4">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <template x-for="row in rows" :key="'res-'+row.index">
                        <span>
                            <input type="hidden" :name="'resolutions['+row.index+'][supplier_id]'" :value="row.supplierId">
                            <input type="hidden" :name="'resolutions['+row.index+'][excluded]'" :value="row.excluded ? '1' : ''">
                        </span>
                    </template>

                    <p class="text-sm" :class="allResolved ? 'text-status-success' : 'text-status-warning'">
                        <span x-show="allResolved">Toutes les lignes sont rattachées ou retirées.</span>
                        <span x-show="!allResolved"><span x-text="unresolvedCount"></span> ligne(s) restant à résoudre.</span>
                    </p>

                    <button type="submit" :disabled="!allResolved"
                        class="inline-flex items-center px-4 py-2 bg-brand-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-brand-700 disabled:opacity-40 disabled:cursor-not-allowed">
                        Valider l'import
                    </button>
                </form>
            </div>

            <a href="{{ route('balances.create') }}" class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 underline">
                ← Annuler et revenir
            </a>

        </div>
    </div>
</x-app-layout>
