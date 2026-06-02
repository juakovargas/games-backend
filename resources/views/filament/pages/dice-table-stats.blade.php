<x-filament-panels::page>
    <div class="space-y-6">
        <x-admin.filter-panel
            :title="__('admin.stats.dice_table_dashboard_filters')"
            :description="__('admin.stats.dice_table_dashboard_description')"
        >
            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.stats.period') }}</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="periodDays">
                        @foreach ($this->periodOptions() as $days => $label)
                            <option value="{{ $days }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.user') }}</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="selectedUserId">
                        <option value="">{{ __('admin.stats.all_users') }}</option>
                        @foreach ($this->userOptions() as $id => $email)
                            <option value="{{ $id }}">{{ $email }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.session') }}</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="selectedSessionUuid">
                        <option value="">{{ __('admin.stats.all_sessions') }}</option>
                        @foreach ($this->sessionOptions() as $uuid => $label)
                            <option value="{{ $uuid }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.combination_name') }}</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="selectedCombinationName">
                        <option value="">{{ __('admin.stats.all_combinations') }}</option>
                        @foreach ($this->combinationOptions() as $combination => $label)
                            <option value="{{ $combination }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <label class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 dark:border-white/10 dark:bg-white/5">
                <input
                    type="checkbox"
                    wire:model.live="includeDemoData"
                    class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-gray-900"
                >
                <span>
                    <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.stats.include_demo_data') }}</span>
                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ __('admin.stats.include_demo_data_hint') }}</span>
                </span>
            </label>

            <div class="flex items-end">
                <x-filament::button color="gray" outlined wire:click="$refresh" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowPath">
                    {{ __('admin.stats.refresh') }}
                </x-filament::button>
            </div>
        </x-admin.filter-panel>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($this->dashboardKpis() as $kpi)
                <x-admin.kpi-card
                    :label="$kpi['label']"
                    :value="$kpi['value']"
                    :description="$kpi['description']"
                    :tone="$kpi['tone']"
                    :icon="$kpi['icon']"
                    :trend="$kpi['trend']"
                />
            @endforeach
        </section>

        <section class="grid gap-6 xl:grid-cols-3">
            <x-admin.chart-panel
                class="xl:col-span-2"
                :title="__('admin.stats.dice_table_rolls_by_day')"
                :description="__('admin.stats.chart_dice_table_daily_hint')"
                type="line"
                :data="$this->rollsByDayChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedCalendarDays"
            />
            <x-admin.chart-panel
                :title="__('admin.stats.combination_distribution')"
                :description="__('admin.stats.chart_combinations_hint')"
                type="doughnut"
                :data="$this->combinationDistributionChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedChartPie"
            />
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <x-admin.chart-panel
                :title="__('admin.stats.top_dice_table_users')"
                :description="__('admin.stats.chart_dice_table_users_hint')"
                type="bar"
                :data="$this->topUsersChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedUserGroup"
            />
            <x-admin.chart-panel
                :title="__('admin.stats.combination_trend')"
                :description="__('admin.stats.chart_combination_trend_hint')"
                type="line"
                :data="$this->combinationTrendChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowTrendingUp"
            />
        </section>

        <x-admin.table-panel
            :title="__('admin.stats.poker_combinations')"
            :description="__('admin.stats.poker_combinations_hint')"
            :rows="$this->combinationCounts()"
            :columns="[__('admin.fields.combination_name'), __('admin.stats.total'), __('admin.stats.percentage'), __('admin.stats.latest_occurrence')]"
            min-width="44rem"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedSquares2x2"
        >
            @foreach ($this->combinationCounts() as $row)
                <tr>
                    <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">
                        <x-filament::badge color="gray">{{ __("admin.combinations.{$row['combination_name']}") }}</x-filament::badge>
                    </td>
                    <td class="px-3 py-3">{{ $row['total'] }}</td>
                    <td class="px-3 py-3"><x-filament::badge color="info">{{ $row['percentage'] }}</x-filament::badge></td>
                    <td class="px-3 py-3">{{ $this->formatDateTime($row['latest_occurrence']) }}</td>
                </tr>
            @endforeach
        </x-admin.table-panel>

        <x-admin.table-panel
            :title="__('admin.stats.latest_dice_table_rolls')"
            :description="__('admin.stats.latest_dice_table_rolls_hint')"
            :rows="$this->latestRolls()"
            :columns="[__('admin.fields.roll_uuid'), __('admin.fields.user'), __('admin.fields.session'), __('admin.fields.result'), __('admin.fields.interpreted_results'), __('admin.fields.combination_name'), __('admin.fields.rolled_at')]"
            min-width="70rem"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedCubeTransparent"
        >
            @foreach ($this->latestRolls() as $roll)
                <tr>
                    <td class="px-3 py-3 font-mono text-xs">{{ $roll->roll_uuid }}</td>
                    <td class="px-3 py-3">{{ $roll->user?->email ?? __('admin.common.guest') }}</td>
                    <td class="px-3 py-3 font-mono text-xs">{{ $roll->session?->uuid ?? __('admin.common.empty') }}</td>
                    <td class="px-3 py-3 font-mono text-xs">{{ $this->formatDiceResults($roll->result) }}</td>
                    <td class="px-3 py-3 font-mono text-xs">{{ $this->formatDiceResults($roll->interpreted_results) }}</td>
                    <td class="px-3 py-3">
                        <x-filament::badge color="gray">
                            {{ $roll->combination_name ? __("admin.combinations.{$roll->combination_name}") : __('admin.common.empty') }}
                        </x-filament::badge>
                    </td>
                    <td class="px-3 py-3">{{ $this->formatDateTime($roll->rolled_at) }}</td>
                </tr>
            @endforeach
        </x-admin.table-panel>

        <section class="grid gap-6 xl:grid-cols-2">
            <x-admin.table-panel
                :title="__('admin.stats.top_dice_table_users')"
                :description="__('admin.stats.top_dice_table_users_hint')"
                :rows="$this->topUsers()"
                :columns="[__('admin.fields.user'), __('admin.stats.total_poker_rolls'), __('admin.stats.most_common_combination'), __('admin.stats.latest_roll')]"
                min-width="46rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedUserGroup"
            >
                @foreach ($this->topUsers() as $row)
                    <tr>
                        <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $row['user'] }}</td>
                        <td class="px-3 py-3">{{ $row['total_rolls'] }}</td>
                        <td class="px-3 py-3"><x-filament::badge color="gray">{{ $row['most_common_combination'] }}</x-filament::badge></td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($row['latest_roll']) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>

            <x-admin.table-panel
                :title="__('admin.stats.top_dice_table_sessions')"
                :description="__('admin.stats.top_dice_table_sessions_hint')"
                :rows="$this->topSessions()"
                :columns="[__('admin.fields.session'), __('admin.fields.participants'), __('admin.stats.total_rolls'), __('admin.stats.latest_activity')]"
                min-width="46rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedRectangleStack"
            >
                @foreach ($this->topSessions() as $row)
                    <tr>
                        <td class="px-3 py-3 font-mono text-xs">{{ $row->session_uuid }}</td>
                        <td class="px-3 py-3">{{ $row->participants }}</td>
                        <td class="px-3 py-3">{{ $row->total_rolls }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($row->latest_activity) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>
        </section>
    </div>
</x-filament-panels::page>
