@props([
    'title',
    'description' => null,
    'type' => 'bar',
    'data' => ['labels' => [], 'datasets' => []],
    'icon' => \Filament\Support\Icons\Heroicon::OutlinedChartBar,
    'emptyTitle' => __('admin.stats.empty_chart_title'),
    'emptyMessage' => __('admin.stats.empty_chart_message'),
])

@php
    $datasets = collect($data['datasets'] ?? []);
    $total = $datasets
        ->flatMap(fn (array $dataset): array => $dataset['data'] ?? [])
        ->sum();
    $hasData = count($data['labels'] ?? []) > 0 && $total > 0;
    $options = [
        'responsive' => true,
        'maintainAspectRatio' => false,
        'plugins' => [
            'legend' => ['display' => $type !== 'bar'],
        ],
        'scales' => in_array($type, ['doughnut', 'pie'], true) ? [] : [
            'x' => ['grid' => ['display' => false]],
            'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
        ],
    ];
@endphp

<x-filament::section
    :heading="$title"
    :description="$description"
    :icon="$icon"
    {{ $attributes->class(['h-full']) }}
>
    @if ($hasData)
        <div
            x-load
            x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('chart', 'filament/widgets') }}"
            wire:ignore
            data-chart-type="{{ $type }}"
            x-data="chart({
                cachedData: @js($data),
                options: @js($options),
                type: @js($type),
            })"
            class="fi-wi-chart-canvas-ctn h-72"
        >
            <canvas x-ref="canvas" class="h-full w-full"></canvas>
            <span x-ref="backgroundColorElement" class="fi-wi-chart-bg-color"></span>
            <span x-ref="borderColorElement" class="fi-wi-chart-border-color"></span>
            <span x-ref="gridColorElement" class="fi-wi-chart-grid-color"></span>
            <span x-ref="textColorElement" class="fi-wi-chart-text-color"></span>
        </div>
    @else
        <x-admin.empty-state
            :title="$emptyTitle"
            :message="$emptyMessage"
            :icon="$icon"
        />
    @endif
</x-filament::section>
