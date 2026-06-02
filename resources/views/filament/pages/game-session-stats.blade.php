<x-filament-panels::page>
    <div class="space-y-6">
        <x-admin.filter-panel
            :title="__('admin.stats.session_dashboard_filters')"
            :description="__('admin.stats.session_dashboard_description')"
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
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.game_mode') }}</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="selectedModeId">
                        <option value="">{{ __('admin.stats.all_modes') }}</option>
                        @foreach ($this->modeOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.status') }}</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="selectedStatus">
                        <option value="">{{ __('admin.stats.all_statuses') }}</option>
                        @foreach ($this->statusOptions() as $status => $label)
                            <option value="{{ $status }}">{{ $label }}</option>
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
                :title="__('admin.stats.sessions_by_day')"
                :description="__('admin.stats.chart_sessions_daily_hint')"
                type="line"
                :data="$this->sessionsByDayChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedCalendarDays"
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
                :title="__('admin.stats.sessions_by_game')"
                :description="__('admin.stats.chart_sessions_game_hint')"
                type="bar"
                :data="$this->sessionsByGameChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedPuzzlePiece"
            />
            <x-admin.chart-panel
                :title="__('admin.stats.sessions_by_mode')"
                :description="__('admin.stats.chart_sessions_mode_hint')"
                type="bar"
                :data="$this->sessionsByModeChart()"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedSquares2x2"
            />
        </section>

        <x-admin.table-panel
            :title="__('admin.stats.latest_sessions')"
            :description="__('admin.stats.latest_sessions_hint')"
            :rows="$this->latestSessions()"
            :columns="[__('admin.fields.uuid'), __('admin.fields.game'), __('admin.fields.game_mode'), __('admin.fields.status'), __('admin.fields.participants'), __('admin.fields.created_by'), __('admin.fields.created_at'), __('admin.fields.last_activity_at')]"
            min-width="70rem"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedPlayCircle"
        >
            @foreach ($this->latestSessions() as $session)
                <tr>
                    <td class="px-3 py-3 font-mono text-xs">{{ $session->uuid }}</td>
                    <td class="px-3 py-3">{{ $session->game?->name ?? __('admin.common.empty') }}</td>
                    <td class="px-3 py-3">{{ $session->mode?->name ?? __('admin.common.empty') }}</td>
                    <td class="px-3 py-3">
                        <x-filament::badge :color="$this->statusBadgeColor($session->status)">
                            {{ __("admin.status.sessions.{$session->status}") }}
                        </x-filament::badge>
                    </td>
                    <td class="px-3 py-3">{{ $session->participants_count }}</td>
                    <td class="px-3 py-3">{{ $session->creator?->email ?? __('admin.common.empty') }}</td>
                    <td class="px-3 py-3">{{ $this->formatDateTime($session->created_at) }}</td>
                    <td class="px-3 py-3">{{ $this->formatDateTime($session->last_activity_at) }}</td>
                </tr>
            @endforeach
        </x-admin.table-panel>

        <section class="grid gap-6 xl:grid-cols-2">
            <x-admin.table-panel
                :title="__('admin.stats.top_sessions_by_activity')"
                :description="__('admin.stats.top_sessions_by_activity_hint')"
                :rows="$this->topSessionsByActivity()"
                :columns="[__('admin.fields.uuid'), __('admin.fields.game'), __('admin.fields.game_mode'), __('admin.fields.status'), __('admin.fields.participants'), __('admin.stats.total_rolls'), __('admin.fields.last_activity_at')]"
                min-width="64rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedRectangleStack"
            >
                @foreach ($this->topSessionsByActivity() as $session)
                    <tr>
                        <td class="px-3 py-3 font-mono text-xs">{{ $session->uuid }}</td>
                        <td class="px-3 py-3">{{ $session->game?->name ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">{{ $session->mode?->name ?? __('admin.common.empty') }}</td>
                        <td class="px-3 py-3">
                            <x-filament::badge :color="$this->statusBadgeColor($session->status)">
                                {{ __("admin.status.sessions.{$session->status}") }}
                            </x-filament::badge>
                        </td>
                        <td class="px-3 py-3">{{ $session->participants_count }}</td>
                        <td class="px-3 py-3">{{ $session->dice_rolls_count }}</td>
                        <td class="px-3 py-3">{{ $this->formatDateTime($session->last_activity_at) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>

            <x-admin.table-panel
                :title="__('admin.stats.sessions_by_game')"
                :description="__('admin.stats.sessions_by_game_hint')"
                :rows="$this->sessionsByGame()"
                :columns="[__('admin.fields.game'), __('admin.stats.total'), __('admin.status.sessions.waiting'), __('admin.status.sessions.active'), __('admin.status.sessions.finished'), __('admin.status.sessions.cancelled')]"
                min-width="46rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedPuzzlePiece"
            >
                @foreach ($this->sessionsByGame() as $row)
                    <tr>
                        <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $row->game }}</td>
                        <td class="px-3 py-3">{{ $row->total }}</td>
                        <td class="px-3 py-3"><x-filament::badge color="warning">{{ $row->waiting }}</x-filament::badge></td>
                        <td class="px-3 py-3"><x-filament::badge color="success">{{ $row->active }}</x-filament::badge></td>
                        <td class="px-3 py-3"><x-filament::badge color="info">{{ $row->finished }}</x-filament::badge></td>
                        <td class="px-3 py-3"><x-filament::badge color="danger">{{ $row->cancelled }}</x-filament::badge></td>
                    </tr>
                @endforeach
            </x-admin.table-panel>

            <x-admin.table-panel
                :title="__('admin.stats.sessions_by_mode')"
                :description="__('admin.stats.sessions_by_mode_hint')"
                :rows="$this->sessionsByMode()"
                :columns="[__('admin.fields.game'), __('admin.fields.game_mode'), __('admin.stats.total'), __('admin.status.sessions.active'), __('admin.status.sessions.finished'), __('admin.stats.average_participants')]"
                min-width="52rem"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedSquares2x2"
            >
                @foreach ($this->sessionsByMode() as $row)
                    <tr>
                        <td class="px-3 py-3">{{ $row->game }}</td>
                        <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $row->mode }}</td>
                        <td class="px-3 py-3">{{ $row->total }}</td>
                        <td class="px-3 py-3"><x-filament::badge color="success">{{ $row->active }}</x-filament::badge></td>
                        <td class="px-3 py-3"><x-filament::badge color="info">{{ $row->finished }}</x-filament::badge></td>
                        <td class="px-3 py-3">{{ number_format((float) $row->average_participants, 1) }}</td>
                    </tr>
                @endforeach
            </x-admin.table-panel>
        </section>
    </div>
</x-filament-panels::page>
