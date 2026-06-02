@props([
    'title' => __('admin.stats.filters'),
    'description' => __('admin.stats.filters_description'),
    'icon' => \Filament\Support\Icons\Heroicon::OutlinedFunnel,
])

<x-filament::section
    compact
    :heading="$title"
    :description="$description"
    :icon="$icon"
>
    <div {{ $attributes->class(['grid gap-4 md:grid-cols-3 xl:grid-cols-6']) }}>
        {{ $slot }}
    </div>
</x-filament::section>
