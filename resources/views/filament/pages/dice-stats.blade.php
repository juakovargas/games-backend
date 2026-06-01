<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-2">
        <x-stats-table :title="__('admin.stats.rolls_by_dice_type')" :rows="$this->rollsByDiceType()" first="item" second="total" />
        <x-stats-table :title="__('admin.stats.rolls_by_sides')" :rows="$this->rollsBySides()" first="item" second="total" />
        <x-stats-table :title="__('admin.stats.rolls_by_dice_count')" :rows="$this->rollsByDiceCount()" first="item" second="total" />
        <x-stats-table :title="__('admin.stats.rolls_by_day')" :rows="$this->rollsByDay()" first="item" second="total" />
        <x-stats-table :title="__('admin.stats.common_numeric_totals')" :rows="$this->commonNumericResultTotals()" first="item" second="total" />
        <x-stats-table :title="__('admin.stats.top_users_by_dice_rolls')" :rows="$this->topUsersByRolls()" first="item" second="total" />

        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 lg:col-span-2">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('admin.stats.latest_dice_rolls') }}</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="py-2 pe-4">{{ __('admin.fields.rolled_at') }}</th>
                            <th class="py-2 pe-4">{{ __('admin.fields.email') }}</th>
                            <th class="py-2 pe-4">{{ __('admin.fields.dice_type') }}</th>
                            <th class="py-2 pe-4">{{ __('admin.fields.dice_count') }}</th>
                            <th class="py-2 pe-4">{{ __('admin.fields.dice_sides') }}</th>
                            <th class="py-2 pe-4">{{ __('admin.fields.result') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @forelse ($this->latestRolls() as $roll)
                            <tr>
                                <td class="py-2 pe-4">{{ $roll->rolled_at?->format('Y-m-d H:i') }}</td>
                                <td class="py-2 pe-4">{{ $roll->user?->email ?? __('admin.common.empty') }}</td>
                                <td class="py-2 pe-4">{{ $roll->dice_type }}</td>
                                <td class="py-2 pe-4">{{ $roll->dice_count }}</td>
                                <td class="py-2 pe-4">{{ $roll->dice_sides }}</td>
                                <td class="py-2 pe-4">{{ implode(', ', $roll->result ?? []) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="py-3 text-gray-500 dark:text-gray-400" colspan="6">{{ __('admin.common.no_records') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
