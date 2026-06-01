<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('admin.stats.summary') }}</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.stats.sessions_created_today') }}</dt>
                    <dd class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $this->sessionsCreatedToday() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.stats.sessions_finished_today') }}</dt>
                    <dd class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $this->sessionsFinishedToday() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.stats.average_session_duration') }}</dt>
                    <dd class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $this->averageSessionDuration() }}</dd>
                </div>
            </dl>
        </section>

        <x-stats-table :title="__('admin.stats.sessions_by_status')" :rows="$this->sessionsByStatus()" first="status" second="total" />
        <x-stats-table :title="__('admin.stats.sessions_by_game')" :rows="$this->sessionsByGame()" first="name" second="total" />
        <x-stats-table :title="__('admin.stats.sessions_by_mode')" :rows="$this->sessionsByMode()" first="name" second="total" />

        <x-session-list :title="__('admin.stats.latest_active_sessions')" :sessions="$this->latestActiveSessions()" />
        <x-session-list :title="__('admin.stats.latest_finished_sessions')" :sessions="$this->latestFinishedSessions()" />
    </div>
</x-filament-panels::page>
