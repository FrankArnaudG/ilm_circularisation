<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lien invalide</title>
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
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 dark:bg-red-900/20">
                <svg class="h-7 w-7 text-status-danger" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a1 1 0 00.86 1.5h18.64a1 1 0 00.86-1.5L13.71 3.86a1 1 0 00-1.72 0z" />
                </svg>
            </span>

            <h1 class="mt-5 text-xl font-semibold text-gray-900 dark:text-gray-100">Lien invalide</h1>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400 max-w-sm mx-auto">
                Ce lien de confirmation de solde n'existe pas ou a déjà été utilisé.
                Si vous pensez qu'il s'agit d'une erreur, merci de contacter votre interlocuteur habituel.
            </p>
        </div>
    </main>
</body>
</html>
