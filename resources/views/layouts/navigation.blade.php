<!-- Fond assombri derrière la sidebar quand elle est ouverte sur mobile -->
<div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-gray-900/50 lg:hidden"></div>

<aside x-cloak
    :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', sidebarCollapsed ? 'lg:hidden' : '']"
    class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 transition-transform duration-200 ease-in-out lg:static lg:translate-x-0">

    <!-- Logo -->
    <div class="flex h-16 shrink-0 items-center justify-between px-4 border-b border-gray-100 dark:border-gray-700">
        <a href="{{ route('dashboard') }}" class="flex items-center">
            <span class="text-lg font-semibold text-gray-800 dark:text-gray-200">Circularisation</span>
        </a>

        <button @click="sidebarOpen = false" aria-label="Fermer le menu"
            class="lg:hidden inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none">
            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <button @click="sidebarCollapsed = true" aria-label="Réduire le menu"
            class="hidden lg:inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none">
            <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
        </button>
    </div>

    <!-- Liens de navigation -->
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" :match="['/dashboard']">
            {{ __('Dashboard') }}
        </x-sidebar-link>
        <x-sidebar-link :href="route('campaigns.index')" :active="request()->routeIs('campaigns.*')" :match="['/campagnes', '/demandes']">
            Circularisation
        </x-sidebar-link>
        <x-sidebar-link :href="route('balances.create')" :active="request()->routeIs('balances.*')" :match="['/balances']">
            Balances
        </x-sidebar-link>
        <x-sidebar-link :href="route('reconciliation.index')" :active="request()->routeIs('reconciliation.*')" :match="['/rapprochement']">
            Rapprochement
        </x-sidebar-link>
        <x-sidebar-link :href="route('referentiel.index')" :active="request()->routeIs('referentiel.*')" :match="['/referentiel']">
            Référentiel
        </x-sidebar-link>
        @if (Auth::user()->role === 'admin')
            <x-sidebar-link :href="route('audit.index')" :active="request()->routeIs('audit.*')" :match="['/audit']">
                Journal d'audit
            </x-sidebar-link>
            <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')" :match="['/utilisateurs']">
                Gestion des utilisateurs
            </x-sidebar-link>
        @endif
    </nav>

    <!-- Utilisateur / déconnexion -->
    <div class="border-t border-gray-100 dark:border-gray-700 p-3">
        <x-dropdown align="left" width="56" direction="up">
            <x-slot name="trigger">
                <button class="flex w-full items-center justify-between rounded-md px-3 py-2 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-gray-200 focus:outline-none transition ease-in-out duration-150">
                    <span class="truncate">{{ Auth::user()->name }}</span>

                    <svg class="ms-1 h-4 w-4 fill-current shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </x-slot>

            <x-slot name="content">
                <x-dropdown-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-dropdown-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-dropdown-link :href="route('logout')" data-no-swup
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-dropdown-link>
                </form>
            </x-slot>
        </x-dropdown>
    </div>
</aside>
