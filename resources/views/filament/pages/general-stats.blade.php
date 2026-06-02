<x-filament-panels::page>
    <div class="space-y-6">
        <x-admin.filter-panel
            :title="__('admin.stats.general_dashboard_filters')"
            :description="__('admin.stats.general_dashboard_description')"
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
                :title="__('admin.stats.new_users_by_day')"
                :description="__('admin.stats.chart_users_growth_hint')"
                type="line"
                :data="$this->usersByDayChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedUsers"
            />
            <x-admin.chart-panel
                :title="__('admin.stats.sessions_by_status')"
                :description="__('admin.stats.chart_sessions_status_hint')"
                type="doughnut"
                :data="$this->sessionsByStatusChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedChartPie"
            />
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <x-admin.chart-panel
                :title="__('admin.stats.dice_rolls_by_day')"
                :description="__('admin.stats.chart_rolls_daily_hint')"
                type="bar"
                :data="$this->diceRollsByDayChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedCube"
            />
            <x-admin.chart-panel
                :title="__('admin.stats.activity_by_game')"
                :description="__('admin.stats.chart_activity_game_hint')"
                type="bar"
                :data="$this->activityByGameChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedPuzzlePiece"
            />
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <x-admin.table-panel
                :title="__('admin.stats.latest_users')"
                :description="__('admin.stats.latest_users_hint')"
                :rows="$this->latestUsers()"
                :columns="[__('admin.fields.name'), __('admin.fields.email'), __('admin.fields.display_name'), __('admin.fields.created_at'), __('admin.fields.last_seen_at'), __('admin.fields.status')]"
                min-width="56rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedUsers"
            >
                @foreach ($this->latestUsers() as $user)
                    @php($status = $this->userStatus($user))
                    <tr>
                        <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $user->name }}</td>
                        <td class="px-3 py-3">{{ $user->email }}</td>
                        <td class="px-3 py-3">{{ $user->playerProfile?->display_name ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($user->created_at) }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($user->last_seen_at) }}</td>
                        <td class="px-3 py-3"><x-filament::badge :color="$status['color']">{{ $status['label'] }}</x-filament::badge></td>
                    </tr>
                @endforeach
            </x-admin.table-panel>

            <x-admin.table-panel
                :title="__('admin.stats.latest_dice_rolls')"
                :description="__('admin.stats.latest_rolls_hint')"
                :rows="$this->latestDiceRolls()"
                :columns="[__('admin.fields.roll_uuid'), __('admin.fields.game'), __('admin.fields.user'), __('admin.fields.dice_type'), __('admin.fields.dice_count'), __('admin.fields.dice_sides'), __('admin.fields.result'), __('admin.fields.rolled_at')]"
                min-width="64rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedCube"
            >
                @foreach ($this->latestDiceRolls() as $roll)
                    <tr>
                        <td class="px-3 py-3 font-mono text-xs">{{ $roll->roll_uuid }}</td>
                        <td class="px-3 py-3">{{ $roll->game?->name ?? $roll->session?->game?->name ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">{{ $roll->user?->email ?? __('admin.common.guest') }}</td>
                        <td class="px-3 py-3"><x-filament::badge color="gray">{{ $roll->dice_type ?? __('admin.common.empty') }}</x-filament::badge></td>
                        <td class="px-3 py-3">{{ $roll->dice_count }}</td>
                        <td class="px-3 py-3">{{ $roll->dice_sides }}</td>
                        <td class="px-3 py-3 font-mono text-xs">{{ $this->formatDiceResults($roll->result) }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($roll->rolled_at) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <x-admin.table-panel
                :title="__('admin.stats.most_active_games')"
                :description="__('admin.stats.most_active_games_hint')"
                :rows="$this->mostActiveGames()"
                :columns="[__('admin.fields.game'), __('admin.fields.sessions'), __('admin.widgets.total_dice_rolls'), __('admin.stats.active_users'), __('admin.stats.latest_activity')]"
                min-width="42rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedPuzzlePiece"
            >
                @foreach ($this->mostActiveGames() as $game)
                    <tr>
                        <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $game->game }}</td>
                        <td class="px-3 py-3">{{ $game->sessions_count }}</td>
                        <td class="px-3 py-3">{{ $game->dice_rolls_count }}</td>
                        <td class="px-3 py-3">{{ $game->active_users }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($game->latest_activity) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>

            <x-admin.table-panel
                :title="__('admin.stats.country_distribution')"
                :description="__('admin.stats.country_distribution_hint')"
                :rows="$this->countryDistribution()"
                :columns="[__('admin.fields.country'), __('admin.widgets.total_users'), __('admin.stats.percentage'), __('admin.stats.latest_activity')]"
                min-width="42rem"
                :empty-title="__('admin.stats.country_empty_title')"
                :empty-message="__('admin.stats.country_empty_message')"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedGlobeEuropeAfrica"
            >
                @foreach ($this->countryDistribution() as $row)
                    <tr>
                        <td class="px-3 py-3">
                            <div class="font-medium text-gray-950 dark:text-white">{{ $row['country'] }}</div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                <div class="h-full rounded-full bg-primary-500" style="width: {{ $row['percentage_value'] }}%"></div>
                            </div>
                        </td>
                        <td class="px-3 py-3">{{ $row['users_count'] }}</td>
                        <td class="px-3 py-3"><x-filament::badge color="info">{{ $row['percentage'] }}</x-filament::badge></td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($row['latest_activity']) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>
        </section>
    </div>
</x-filament-panels::page>
