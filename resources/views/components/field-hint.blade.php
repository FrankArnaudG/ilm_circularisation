@props(['label', 'for'])

<div class="inline-flex items-center gap-1" x-data="{ open: false }">
    <x-input-label :for="$for ?? null" :value="$label" />

    <button type="button" @click="open = !open" @click.outside="open = false"
        :aria-label="'Qu\'est-ce que ' + {{ json_encode($label) }} + ' ?'"
        class="relative inline-flex h-4 w-4 items-center justify-center rounded-full bg-brand-100 text-brand-700 text-[10px] font-bold hover:bg-brand-200 dark:bg-brand-900 dark:text-brand-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
        i

        <div x-show="open" x-cloak
            class="absolute left-0 top-6 z-20 w-64 rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-3 text-left text-xs font-normal normal-case text-gray-700 dark:text-gray-300 shadow-lg">
            {{ $slot }}
        </div>
    </button>
</div>
