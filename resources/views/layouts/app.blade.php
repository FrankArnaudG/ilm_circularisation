<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div x-data="{
                sidebarOpen: false,
                sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === '1',
            }"
            x-effect="localStorage.setItem('sidebarCollapsed', sidebarCollapsed ? '1' : '0')"
            class="min-h-screen bg-gray-100 dark:bg-gray-900 lg:flex">
            @include('layouts.navigation')

            <div id="swup" class="flex-1 min-w-0">
                <!-- Barre mobile : logo + bouton d'ouverture de la sidebar -->
                <div class="sticky top-0 z-30 flex items-center gap-4 border-b border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-3 lg:hidden">
                    <button @click="sidebarOpen = true" aria-label="Ouvrir le menu"
                        class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none">
                        <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <x-application-logo class="block h-8 w-auto fill-current text-gray-800 dark:text-gray-200" />
                </div>

                <!-- Barre bureau : réouvre la sidebar quand elle a été réduite -->
                <div x-show="sidebarCollapsed" x-cloak class="hidden lg:flex sticky top-0 z-30 items-center border-b border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-2">
                    <button @click="sidebarCollapsed = false" aria-label="Ouvrir le menu"
                        class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none">
                        <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>

                <!-- Page Heading -->
                @isset($header)
                    <header class="bg-white dark:bg-gray-800 shadow">
                        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <!-- Page Content -->
                <main>
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
