@props(['active', 'match' => []])

@php
$activeClasses = 'flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium bg-brand-50 text-brand-700 dark:bg-brand-900/40 dark:text-brand-200';
$inactiveClasses = 'flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-gray-200';
$classes = ($active ?? false) ? $activeClasses : $inactiveClasses;
@endphp

<a data-sidebar-link data-match="{{ implode(',', $match) }}" data-active-class="{{ $activeClasses }}" data-inactive-class="{{ $inactiveClasses }}" {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
