<x-guest-layout>
    <div class="text-center space-y-4">
        <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
            Compte en attente d'activation
        </h1>

        <p class="text-sm text-gray-600 dark:text-gray-400">
            Ton compte a bien été créé mais doit encore être activé par un
            administrateur avant que tu puisses accéder à l'application.
            Merci de patienter — tu recevras l'accès dès que ton compte sera
            activé.
        </p>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <x-primary-button type="submit">
                Se déconnecter
            </x-primary-button>
        </form>
    </div>
</x-guest-layout>
