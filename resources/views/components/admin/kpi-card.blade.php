@props([
    'label',
    'value',
    'description' => null,
    'tone' => 'gray',
    'icon' => \Filament\Support\Icons\Heroicon::OutlinedChartBar,
    'trend' => null,
])

@php
    $iconColor = match ($tone) {
        'success' => 'success',
        'warning' => 'warning',
        'danger' => 'danger',
        'info' => 'info',
        default => 'gray',
    };
@endphp

<x-filament::section
    compact
    :heading="$label"
    :icon="$icon"
    :icon-color="$iconColor"
    {{ $attributes->class(['h-full']) }}
>
    <div class="flex min-h-24 flex-col justify-between gap-3">
        <div class="text-3xl font-semibold tracking-normal text-gray-950 dark:text-white">
            {{ is_numeric($value) ? number_format((float) $value) : $value }}
        </div>

        <div class="space-y-2">
            @if ($description)
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
            @endif

            @if ($trend)
                <x-filament::badge :color="$iconColor">{{ $trend }}</x-filament::badge>
            @endif
        </div>
    </div>
</x-filament::section>
