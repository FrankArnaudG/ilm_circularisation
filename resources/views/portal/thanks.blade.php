<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Déclaration envoyée</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen">
    <header class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
        <div class="max-w-3xl mx-auto px-4 py-4 flex items-center gap-2">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-brand-600 text-white">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
            <span class="font-semibold text-gray-800 dark:text-gray-200">Portail de circularisation</span>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-16">
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl overflow-hidden text-center px-6 py-12">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 dark:bg-emerald-900/20">
                <svg class="h-7 w-7 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </span>

            <h1 class="mt-5 text-xl font-semibold text-gray-900 dark:text-gray-100">Merci.</h1>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400 max-w-sm mx-auto">
                Votre déclaration de solde a bien été enregistrée. Nous reviendrons vers vous
                uniquement si un écart nécessite des justificatifs complémentaires.
            </p>
        </div>

        <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-500">
            Vous pouvez fermer cette page en toute sécurité.
        </p>
    </main>
</body>
</html>
