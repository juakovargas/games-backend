@props([
    'title',
    'description' => null,
    'columns' => [],
    'rows' => collect(),
    'icon' => \Filament\Support\Icons\Heroicon::OutlinedTableCells,
    'minWidth' => '48rem',
    'emptyTitle' => __('admin.common.no_records'),
    'emptyMessage' => __('admin.common.empty_state_hint'),
])

@php
    $rows = collect($rows);
@endphp

<x-filament::section
    :heading="$title"
    :description="$description"
    :icon="$icon"
>
    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
        <table class="w-full text-left text-sm" style="min-width: {{ $minWidth }}">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                <tr>
                    @foreach ($columns as $column)
                        <th class="px-3 py-2 font-semibold">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                @if ($rows->isEmpty())
                    <tr>
                        <td class="px-3 py-6" colspan="{{ max(1, count($columns)) }}">
                            <x-admin.empty-state
                                :title="$emptyTitle"
                                :message="$emptyMessage"
                            />
                        </td>
                    </tr>
                @else
                    {{ $slot }}
                @endif
            </tbody>
        </table>
    </div>
</x-filament::section>
