<x-filament-panels::page>
    <div class="space-y-6">
        <x-admin.filter-panel
            :title="__('admin.stats.dice_dashboard_filters')"
            :description="__('admin.stats.dice_dashboard_description')"
        >
            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.game') }}</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="selectedGameId">
                        <option value="">{{ __('admin.stats.all_games') }}</option>
                        @foreach ($this->gameOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.dice_type') }}</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="selectedDiceType">
                        <option value="">{{ __('admin.stats.all_dice_types') }}</option>
                        @foreach ($this->diceTypeOptions() as $type => $label)
                            <option value="{{ $type }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.dice_sides') }}</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="selectedSides">
                        <option value="">{{ __('admin.stats.all_sides') }}</option>
                        @foreach ($this->sidesOptions() as $sides => $label)
                            <option value="{{ $sides }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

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
                :title="__('admin.stats.rolls_by_day')"
                :description="__('admin.stats.chart_rolls_daily_hint')"
                type="line"
                :data="$this->rollsByDayChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedCalendarDays"
            />
            <x-admin.chart-panel
                :title="__('admin.stats.rolls_by_dice_type')"
                :description="__('admin.stats.chart_rolls_type_hint')"
                type="doughnut"
                :data="$this->diceTypeDistributionChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedTag"
            />
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <x-admin.chart-panel
                :title="__('admin.stats.rolls_by_sides')"
                :description="__('admin.stats.chart_rolls_sides_hint')"
                type="bar"
                :data="$this->sidesDistributionChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedNumberedList"
            />
            <x-admin.chart-panel
                :title="__('admin.stats.rolls_by_dice_count')"
                :description="__('admin.stats.chart_rolls_count_hint')"
                type="bar"
                :data="$this->diceCountDistributionChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedRectangleGroup"
            />
        </section>

        <x-admin.table-panel
            :title="__('admin.stats.latest_dice_rolls')"
            :description="__('admin.stats.latest_rolls_hint')"
            :rows="$this->latestRolls()"
            :columns="[__('admin.fields.roll_uuid'), __('admin.fields.game'), __('admin.fields.user'), __('admin.fields.session'), __('admin.fields.dice_type'), __('admin.fields.dice_count'), __('admin.fields.dice_sides'), __('admin.fields.result'), __('admin.fields.rolled_at')]"
            min-width="76rem"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedCube"
        >
            @foreach ($this->latestRolls() as $roll)
                <tr>
                    <td class="px-3 py-3 font-mono text-xs">{{ $roll->roll_uuid }}</td>
                    <td class="px-3 py-3">{{ $roll->game?->name ?? $roll->session?->game?->name ?? __('admin.common.empty') }}</td>
                    <td class="px-3 py-3">{{ $roll->user?->email ?? __('admin.common.guest') }}</td>
                    <td class="px-3 py-3 font-mono text-xs">{{ $roll->session?->uuid ?? __('admin.common.empty') }}</td>
                    <td class="px-3 py-3"><x-filament::badge color="gray">{{ $roll->dice_type ?? __('admin.common.empty') }}</x-filament::badge></td>
                    <td class="px-3 py-3">{{ $roll->dice_count }}</td>
                    <td class="px-3 py-3">{{ $roll->dice_sides }}</td>
                    <td class="px-3 py-3">
                        <div class="font-mono text-xs text-gray-950 dark:text-white">{{ $this->formatDiceResults($roll->result) }}</div>
                        @if ($this->formatDiceResults($roll->interpreted_results) !== __('admin.common.empty'))
                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $this->formatDiceResults($roll->interpreted_results) }}</div>
                        @endif
                    </td>
                    <td class="px-3 py-3">{{ $this->formatDateTime($roll->rolled_at) }}</td>
                </tr>
            @endforeach
        </x-admin.table-panel>

        <section class="grid gap-6 xl:grid-cols-2">
            <x-admin.table-panel
                :title="__('admin.stats.top_users_by_dice_rolls')"
                :description="__('admin.stats.top_users_rolls_hint')"
                :rows="$this->topUsersByRolls()"
                :columns="[__('admin.fields.user'), __('admin.stats.total_rolls'), __('admin.stats.latest_roll'), __('admin.widgets.most_used_dice_type')]"
                min-width="42rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedUserGroup"
            >
                @foreach ($this->topUsersByRolls() as $row)
                    <tr>
                        <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $row['user'] }}</td>
                        <td class="px-3 py-3">{{ $row['total_rolls'] }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($row['latest_roll']) }}</td>
                        <td class="px-3 py-3"><x-filament::badge color="gray">{{ $row['most_used_type'] }}</x-filament::badge></td>
                    </tr>
                @endforeach
            </x-admin.table-panel>

            <x-admin.table-panel
                :title="__('admin.stats.rolls_by_dice_type')"
                :description="__('admin.stats.rolls_by_type_hint')"
                :rows="$this->rollsByDiceType()"
                :columns="[__('admin.fields.dice_type'), __('admin.stats.total'), __('admin.stats.percentage'), __('admin.stats.latest_roll')]"
                min-width="42rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedTag"
            >
                @foreach ($this->rollsByDiceType() as $row)
                    <tr>
                        <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $row['dice_type'] }}</td>
                        <td class="px-3 py-3">{{ $row['total'] }}</td>
                        <td class="px-3 py-3"><x-filament::badge color="info">{{ $row['percentage'] }}</x-filament::badge></td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($row['latest_roll']) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>

            <x-admin.table-panel
                :title="__('admin.stats.rolls_by_sides')"
                :description="__('admin.stats.rolls_by_sides_hint')"
                :rows="$this->rollsBySides()"
                :columns="[__('admin.fields.dice_sides'), __('admin.stats.total'), __('admin.stats.average_dice_count'), __('admin.stats.latest_roll')]"
                min-width="42rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedNumberedList"
            >
                @foreach ($this->rollsBySides() as $row)
                    <tr>
                        <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $row['sides'] }}</td>
                        <td class="px-3 py-3">{{ $row['total'] }}</td>
                        <td class="px-3 py-3">{{ $row['average_dice_count'] }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($row['latest_roll']) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>
        </section>
    </div>
</x-filament-panels::page>
