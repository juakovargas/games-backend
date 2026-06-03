<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section compact>
            <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div>
                    <h2 class="text-xl font-semibold tracking-normal text-gray-950 dark:text-white">
                        {{ __('admin.panel.brand') }}
                    </h2>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <x-filament::badge color="gray">{{ __('admin.stats.environment') }}: {{ $this->environmentName() }}</x-filament::badge>
                        <x-filament::badge color="success">{{ __('admin.stats.api_status') }}: {{ $this->apiStatusLabel() }}</x-filament::badge>
                        <x-filament::badge color="info">{{ __('admin.stats.latest_activity') }}: {{ $this->formatDateTime($this->latestActivityAt()) }}</x-filament::badge>
                    </div>
                </div>

                <div class="grid gap-3 text-sm sm:grid-cols-3 xl:min-w-[36rem]">
                    <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 dark:border-white/10 dark:bg-white/5">
                        <div class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">{{ __('admin.stats.client') }}</div>
                        <div class="mt-1 truncate font-semibold text-gray-950 dark:text-white">{{ $this->latestClientName() }}</div>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 dark:border-white/10 dark:bg-white/5">
                        <div class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">{{ __('admin.fields.game') }}</div>
                        <div class="mt-1 truncate font-semibold text-gray-950 dark:text-white">{{ $this->latestGameName() }}</div>
                    </div>
                    <div class="flex items-center justify-start sm:justify-end">
                        <x-filament::button color="gray" outlined wire:click="$refresh" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowPath">
                            {{ __('admin.stats.refresh') }}
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <x-admin.filter-panel
            :title="__('admin.stats.dashboard_filters')"
            :description="__('admin.stats.dashboard_description')"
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

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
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

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($this->serverStatusCards() as $kpi)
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
                :title="__('admin.stats.operational_activity')"
                :description="__('admin.stats.operational_activity_hint')"
                type="line"
                :data="$this->activityTrendChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedChartBar"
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
            @php($latestClientActivities = $this->latestClientActivities())
            <x-admin.table-panel
                :title="__('admin.stats.latest_client_activity')"
                :description="__('admin.stats.latest_client_activity_hint')"
                :rows="$latestClientActivities"
                :columns="[__('admin.api_testing.method'), __('admin.api_testing.endpoint'), __('admin.api_testing.status'), __('admin.stats.client'), __('admin.fields.game'), __('admin.fields.user'), __('admin.fields.occurred_at')]"
                min-width="62rem"
                :empty-message="__('admin.stats.client_activity_empty_message')"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedCommandLine"
            >
                @foreach ($latestClientActivities as $activity)
                    <tr>
                        <td class="px-3 py-3"><x-filament::badge color="gray">{{ $activity->method ?? __('admin.common.empty') }}</x-filament::badge></td>
                        <td class="px-3 py-3 font-mono text-xs">{{ $activity->endpoint ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">
                            <x-filament::badge :color="$this->statusCodeColor($activity->status_code)">
                                {{ $activity->status_code ?? __('admin.common.empty') }}
                            </x-filament::badge>
                        </td>
                        <td class="px-3 py-3">{{ $activity->client ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">{{ $activity->game?->name ?? $activity->game_code ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">{{ $activity->user?->email ?? __('admin.common.guest') }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($activity->occurred_at) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>

            @php($latestPings = $this->latestPings())
            <x-admin.table-panel
                :title="__('admin.stats.latest_pings')"
                :description="__('admin.stats.latest_pings_hint')"
                :rows="$latestPings"
                :columns="[__('admin.fields.user'), __('admin.stats.client'), __('admin.fields.game'), __('admin.fields.session'), __('admin.stats.app_version'), __('admin.fields.occurred_at')]"
                min-width="56rem"
                :empty-message="__('admin.stats.client_activity_empty_message')"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedSignal"
            >
                @foreach ($latestPings as $ping)
                    <tr>
                        <td class="px-3 py-3">{{ $ping->user?->email ?? __('admin.common.guest') }}</td>
                        <td class="px-3 py-3">{{ $ping->client ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">{{ $ping->game?->name ?? $ping->game_code ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3 font-mono text-xs">{{ $ping->session?->uuid ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">{{ $ping->app_version ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($ping->occurred_at) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            @php($latestDiceRolls = $this->latestDiceRolls())
            <x-admin.table-panel
                :title="__('admin.stats.latest_dice_rolls')"
                :description="__('admin.stats.latest_rolls_hint')"
                :rows="$latestDiceRolls"
                :columns="[__('admin.fields.roll_uuid'), __('admin.fields.game'), __('admin.fields.user'), __('admin.fields.dice_type'), __('admin.fields.result'), __('admin.fields.rolled_at')]"
                min-width="58rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedCube"
            >
                @foreach ($latestDiceRolls as $roll)
                    <tr>
                        <td class="px-3 py-3 font-mono text-xs">{{ $roll->roll_uuid }}</td>
                        <td class="px-3 py-3">{{ $roll->game?->name ?? $roll->session?->game?->name ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">{{ $roll->user?->email ?? __('admin.common.guest') }}</td>
                        <td class="px-3 py-3"><x-filament::badge color="gray">{{ $roll->dice_type ?? __('admin.common.empty') }}</x-filament::badge></td>
                        <td class="px-3 py-3 font-mono text-xs">{{ $this->formatDiceResults($roll->result) }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($roll->rolled_at) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>

            @php($countryDistribution = $this->countryDistribution())
            <x-admin.table-panel
                :title="__('admin.stats.country_distribution')"
                :description="__('admin.stats.country_distribution_hint')"
                :rows="$countryDistribution"
                :columns="[__('admin.fields.country'), __('admin.widgets.total_users'), __('admin.stats.percentage'), __('admin.stats.latest_activity')]"
                min-width="42rem"
                :empty-title="__('admin.stats.country_empty_title')"
                :empty-message="__('admin.stats.country_empty_message')"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedGlobeEuropeAfrica"
            >
                @foreach ($countryDistribution as $row)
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
