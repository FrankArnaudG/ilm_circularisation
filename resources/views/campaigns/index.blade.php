<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Circularisation
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="flex justify-end">
                <a href="{{ route('campaigns.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-brand-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-brand-700">
                    Créer une campagne
                </a>
            </div>

            <div x-data="{
                    status: {{ Illuminate\Support\Js::from($filters['status']) }},
                    supplierId: {{ Illuminate\Support\Js::from($filters['supplier_id'] ? (string) $filters['supplier_id'] : '') }},
                    supplierSearch: {{ Illuminate\Support\Js::from($filters['supplier_name'] ?? '') }},
                    supplierOpen: false,
                    supplierOptions: {{ Illuminate\Support\Js::from($suppliers->map(fn ($supplier) => ['id' => (string) $supplier->id, 'name' => $supplier->unified_name])->values()) }},
                    get filteredSuppliers() {
                        const query = this.supplierSearch.toLowerCase();
                        return query === '' ? this.supplierOptions : this.supplierOptions.filter(option => option.name.toLowerCase().includes(query));
                    },
                    selectSupplier(option) {
                        this.supplierId = option.id;
                        this.supplierSearch = option.name;
                        this.supplierOpen = false;
                        this.apply();
                    },
                    clearSupplier() {
                        this.supplierId = '';
                        this.supplierSearch = '';
                        this.apply();
                    },
                    apply(page = 1) {
                        const params = new URLSearchParams({ status: this.status, page });
                        if (this.supplierId) {
                            params.set('supplier_id', this.supplierId);
                        }

                        const url = '{{ route('campaigns.index') }}?' + params.toString();

                        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(response => response.text())
                            .then(html => {
                                this.$refs.results.innerHTML = html;
                                window.history.replaceState({}, '', url);
                            });
                    },
                }" class="space-y-6">

                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4 flex flex-wrap items-end gap-4">
                    <div>
                        <label for="status" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Statut</label>
                        <select id="status" x-model="status" @change="apply()"
                            class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                            <option value="open">Ouvertes</option>
                            <option value="closed">Clôturées</option>
                            <option value="all">Toutes</option>
                        </select>
                    </div>

                    <div class="relative" @click.outside="supplierOpen = false">
                        <label for="supplier_search" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Fournisseur</label>
                        <input type="text" id="supplier_search" autocomplete="off" x-model="supplierSearch"
                            @focus="supplierOpen = true" @input="supplierOpen = true; supplierId = ''"
                            placeholder="Rechercher un fournisseur…"
                            class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm w-64">

                        <ul x-show="supplierOpen" x-cloak
                            class="absolute z-10 mt-1 max-h-60 w-64 overflow-auto rounded-md bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-lg text-sm">
                            <li @click="clearSupplier()"
                                class="px-3 py-2 cursor-pointer text-gray-500 dark:text-gray-400 hover:bg-brand-50 dark:hover:bg-gray-700 italic">
                                Tous les fournisseurs
                            </li>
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
                </div>

                <div x-ref="results" x-on:click="
                        const link = $event.target.closest('a[href*=\'page=\']');
                        if (link) {
                            $event.preventDefault();
                            apply(new URL(link.href).searchParams.get('page') || 1);
                        }
                    ">
                    @include('campaigns._results')
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
