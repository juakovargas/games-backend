@props([
    'title',
    'rows',
    'first',
    'second',
    'translatePrefix' => null,
])

@php
    $maxValue = collect($rows)->map(fn ($row) => (float) data_get($row, $second, 0))->max() ?: 0;
@endphp

<x-filament::section :heading="$title" compact>
    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                <tr>
                    <th class="px-3 py-2">{{ __('admin.stats.item') }}</th>
                    <th class="px-3 py-2">{{ __('admin.stats.total') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                @forelse ($rows as $row)
                    @php
                        $firstValue = data_get($row, $first);
                        $displayValue = $translatePrefix && $firstValue
                            ? __($translatePrefix . '.' . $firstValue)
                            : ($firstValue ?? __('admin.common.empty'));
                    @endphp
                    <tr>
                        <td class="px-3 py-3">
                            <div class="font-medium text-gray-950 dark:text-white">{{ $displayValue }}</div>
                            @if ($maxValue > 0)
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                    <div class="h-full rounded-full bg-primary-500" style="width: {{ ((float) data_get($row, $second, 0) / $maxValue) * 100 }}%"></div>
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <x-filament::badge color="gray">{{ data_get($row, $second) }}</x-filament::badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-3 py-8" colspan="2">
                            <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-6 text-center dark:border-white/10 dark:bg-gray-950">
                                <div class="text-sm font-medium text-gray-950 dark:text-white">{{ __('admin.common.no_records') }}</div>
                                <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('admin.common.empty_state_hint') }}</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament::section>
