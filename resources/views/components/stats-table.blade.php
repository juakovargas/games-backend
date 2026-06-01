@props([
    'title',
    'rows',
    'first',
    'second',
    'translatePrefix' => null,
])

<section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $title }}</h2>
    <div class="mt-4 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="py-2 pe-4">{{ __('admin.stats.item') }}</th>
                    <th class="py-2 pe-4">{{ __('admin.stats.total') }}</th>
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
                        <td class="py-2 pe-4">{{ $displayValue }}</td>
                        <td class="py-2 pe-4 font-medium text-gray-950 dark:text-white">{{ data_get($row, $second) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="py-3 text-gray-500 dark:text-gray-400" colspan="2">{{ __('admin.common.no_records') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
