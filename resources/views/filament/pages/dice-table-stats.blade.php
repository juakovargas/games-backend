<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('admin.stats.summary') }}</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.widgets.total_dice_rolls') }}</dt>
                    <dd class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $this->totalRolls() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.stats.poker_rolls_today') }}</dt>
                    <dd class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $this->pokerRollsToday() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.stats.average_rolls_per_session') }}</dt>
                    <dd class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $this->averageRollsPerSession() }}</dd>
                </div>
            </dl>
        </section>

        <x-stats-table :title="__('admin.stats.rolls_by_user')" :rows="$this->rollsByUser()" first="name" second="total" />
        <x-stats-table :title="__('admin.stats.rolls_by_session')" :rows="$this->rollsBySession()" first="uuid" second="total" />
        <x-stats-table :title="__('admin.stats.frequent_results')" :rows="$this->frequentResults()" first="normalized_result" second="total" />
        <x-stats-table :title="__('admin.stats.combination_distribution')" :rows="$this->combinationCounts()" first="combination_name" second="total" translate-prefix="admin.combinations" />

        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 lg:col-span-2">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('admin.stats.latest_rolls') }}</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="py-2 pe-4">{{ __('admin.fields.rolled_at') }}</th>
                            <th class="py-2 pe-4">{{ __('admin.fields.email') }}</th>
                            <th class="py-2 pe-4">{{ __('admin.fields.session') }}</th>
                            <th class="py-2 pe-4">{{ __('admin.fields.normalized_result') }}</th>
                            <th class="py-2 pe-4">{{ __('admin.fields.interpreted_results') }}</th>
                            <th class="py-2 pe-4">{{ __('admin.fields.combination_name') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @forelse ($this->latestRolls() as $roll)
                            <tr>
                                <td class="py-2 pe-4">{{ $roll->rolled_at?->format('Y-m-d H:i') }}</td>
                                <td class="py-2 pe-4">{{ $roll->user?->email ?? __('admin.common.empty') }}</td>
                                <td class="py-2 pe-4 font-mono text-xs">{{ $roll->session?->uuid }}</td>
                                <td class="py-2 pe-4">{{ $roll->normalized_result }}</td>
                                <td class="py-2 pe-4">{{ implode(', ', $roll->interpreted_results ?? []) }}</td>
                                <td class="py-2 pe-4">{{ $roll->combination_name ? __("admin.combinations.{$roll->combination_name}") : __('admin.common.empty') }}</td>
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
