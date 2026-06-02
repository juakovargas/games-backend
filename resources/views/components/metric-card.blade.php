@props([
    'label',
    'value',
    'hint' => null,
    'tone' => 'gray',
])

@php
    $accentClasses = match ($tone) {
        'success' => 'border-s-emerald-500',
        'warning' => 'border-s-amber-500',
        'danger' => 'border-s-rose-500',
        'info' => 'border-s-sky-500',
        default => 'border-s-gray-400',
    };

    $badgeColor = match ($tone) {
        'success' => 'success',
        'warning' => 'warning',
        'danger' => 'danger',
        'info' => 'info',
        default => 'gray',
    };
@endphp

<x-filament::section compact {{ $attributes->class(['border-s-4 ' . $accentClasses]) }}>
    <div class="flex items-start justify-between gap-3">
        <div>
            <div class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">{{ $label }}</div>
            <div class="mt-2 text-2xl font-semibold text-gray-950 dark:text-white">{{ $value }}</div>
            @if ($hint)
                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</div>
            @endif
        </div>
        <x-filament::badge :color="$badgeColor">&nbsp;</x-filament::badge>
    </div>
</x-filament::section>
