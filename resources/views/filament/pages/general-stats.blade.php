<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('admin.stats.summary') }}</h2>
            <dl class="mt-4">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.stats.average_session_duration') }}</dt>
                    <dd class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $this->formatSeconds($this->averageSessionDuration()) }}</dd>
                </div>
            </dl>
        </section>

        <x-stats-table :title="__('admin.stats.result_distribution')" :rows="$this->resultDistributionRows()" first="name" second="total" />
        <x-stats-table :title="__('admin.stats.sessions_by_game')" :rows="$this->sessionsByGame()" first="name" second="sessions_count" />
        <x-stats-table :title="__('admin.stats.sessions_by_mode')" :rows="$this->sessionsByModeRows()" first="name" second="total" />
        <x-stats-table :title="__('admin.stats.dice_rolls_by_day')" :rows="$this->diceRollsByDay()" first="day" second="total" />
        <x-stats-table :title="__('admin.stats.new_users_by_day')" :rows="$this->newUsersByDay()" first="day" second="total" />
        <x-stats-table :title="__('admin.stats.active_users_by_day')" :rows="$this->activeUsersByDay()" first="day" second="total" />
    </div>
</x-filament-panels::page>
