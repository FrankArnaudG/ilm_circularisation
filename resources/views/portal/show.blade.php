<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirmation de solde fournisseur</title>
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
                    Confirmation de solde - {{ $circulationRequest->supplier->unified_name }}
                </h1>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    Merci d'indiquer, le solde de votre compte
                    <strong class="text-gray-700 dark:text-gray-300">tel qu'il apparaît dans votre propre
                        comptabilité</strong>,
                    pour l'entité <strong
                        class="text-gray-700 dark:text-gray-300">{{ $circulationRequest->lines->first()->entity->name }}</strong>.
                </p>
            </div>

            @if ($errors->any())
                <div class="mx-6 mt-6 rounded-md border border-status-danger/30 bg-red-50 dark:bg-red-900/20 px-4 py-3">
                    <ul class="list-disc list-inside text-sm text-status-danger">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('portal.store', $token) }}" enctype="multipart/form-data"
                class="p-6 space-y-6">
                @csrf

                @php $line = $circulationRequest->lines->first(); @endphp
                <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-5"
                    x-data="{ direction: 'NOUS_DEVONS' }">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                        <label
                            class="relative flex items-center justify-center text-center cursor-pointer rounded-lg border px-3 py-3 text-sm font-medium transition border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-700 dark:has-[:checked]:bg-brand-900/20 dark:has-[:checked]:text-brand-300">
                            <input type="radio" name="declarations[{{ $line->id }}][direction]" value="NOUS_DEVONS"
                                x-model="direction" class="sr-only" required>
                            Solde débiteur dans vos livres
                        </label>
                        <label
                            class="relative flex items-center justify-center text-center cursor-pointer rounded-lg border px-3 py-3 text-sm font-medium transition border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-700 dark:has-[:checked]:bg-brand-900/20 dark:has-[:checked]:text-brand-300">
                            <input type="radio" name="declarations[{{ $line->id }}][direction]" value="IL_NOUS_DOIT"
                                x-model="direction" class="sr-only">
                            Solde créditeur dans vos livres
                        </label>
                        <label
                            class="relative flex items-center justify-center text-center cursor-pointer rounded-lg border px-3 py-3 text-sm font-medium transition border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-700 dark:has-[:checked]:bg-brand-900/20 dark:has-[:checked]:text-brand-300">
                            <input type="radio" name="declarations[{{ $line->id }}][direction]" value="NUL"
                                x-model="direction" class="sr-only">
                            Solde nul (0,00 €)
                        </label>
                    </div>

                    <template x-if="direction !== 'NUL'">
                        <div class="mb-4">
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1"
                                for="amount-{{ $line->id }}">Montant (€)</label>
                            <div class="relative max-w-xs">
                                <input type="text" id="amount-{{ $line->id }}"
                                    name="declarations[{{ $line->id }}][amount]" placeholder="0,00"
                                    class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 pr-8">
                                <span
                                    class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-gray-400 text-sm">€</span>
                            </div>
                        </div>
                    </template>
                    <template x-if="direction === 'NUL'">
                        <input type="hidden" name="declarations[{{ $line->id }}][amount]" value="0,00">
                    </template>

                    <div x-data="{ fileName: null }">
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1"
                            for="file-{{ $line->id }}">
                            Pièce justificative (relevé de compte en PDF, Excel ou CSV, 10 Mo max)
                        </label>
                        <div class="flex items-center gap-3">
                            <label for="file-{{ $line->id }}"
                                class="shrink-0 cursor-pointer rounded-md bg-brand-50 dark:bg-brand-900/30 px-4 py-2 text-xs font-semibold text-brand-700 dark:text-brand-300 hover:bg-brand-100 dark:hover:bg-brand-900/50">
                                Choisir un fichier
                            </label>
                            <span class="text-sm text-gray-500 dark:text-gray-400"
                                x-text="fileName ?? 'Aucun fichier sélectionné'"></span>
                        </div>
                        <input type="file" id="file-{{ $line->id }}" name="declarations[{{ $line->id }}][file]"
                            accept=".pdf,.xls,.xlsx,.csv" required
                            @change="fileName = $event.target.files[0]?.name ?? null" class="sr-only">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1"
                        for="comment">Commentaire (optionnel)</label>
                    <textarea id="comment" name="comment" rows="3"
                        class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                </div>

                <div
                    class="rounded-md border border-amber-300 bg-amber-50 dark:bg-amber-900/20 dark:border-amber-700 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
                    Merci de bien vérifier vos montants et pièces jointes avant de confirmer :
                    <strong>une fois votre déclaration envoyée, elle ne pourra plus être modifiée.</strong>
                </div>

                <button type="submit"
                    onclick="return confirm('Une fois votre déclaration envoyée, elle ne pourra plus être modifiée.\n\nConfirmez-vous l\'envoi ?');"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 bg-brand-600 border border-transparent rounded-md font-semibold text-sm text-white uppercase tracking-widest hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Envoyer ma déclaration
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-500">
            Ce lien est strictement personnel et confidentiel. Vos données sont transmises de façon sécurisée.
        </p>
    </main>
</body>

</html>