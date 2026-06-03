<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsStatDashboards;
use App\Models\ApiTestLog;
use App\Models\ClientActivityLog;
use App\Models\DiceRoll;
use App\Models\GameSession;
use App\Models\PlayerProfile;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Dashboard extends BaseDashboard
{
    use BuildsStatDashboards;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = -2;

    protected string $view = 'filament.pages.dashboard';

    public string $periodDays = '14';

    public bool $includeDemoData = false;

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.dashboard.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.pages.dashboard.title');
    }

    public function dashboardKpis(): array
    {
        $rollsQuery = $this->diceRollsQuery(false);
        $sessionsQuery = $this->sessionsQuery(false);

        return [
            $this->kpi(__('admin.widgets.total_users'), $this->usersQuery()->count(), __('admin.stats.kpi_total_users_hint'), 'info', Heroicon::OutlinedUsers),
            $this->kpi(__('admin.widgets.users_online'), $this->usersQuery()->where('last_seen_at', '>=', now()->subMinutes(5))->count(), __('admin.stats.kpi_users_online_hint'), 'success', Heroicon::OutlinedSignal),
            $this->kpi(__('admin.widgets.active_sessions'), (clone $sessionsQuery)->where('status', GameSession::STATUS_ACTIVE)->count(), __('admin.stats.kpi_active_sessions_hint'), 'success', Heroicon::OutlinedPlayCircle),
            $this->kpi(__('admin.widgets.dice_rolls_today'), (clone $rollsQuery)->whereDate('rolled_at', today())->count(), __('admin.stats.kpi_rolls_today_hint'), 'warning', Heroicon::OutlinedBolt),
            $this->kpi(__('admin.stats.client_activity_today'), $this->clientActivityToday(), __('admin.stats.kpi_client_activity_today_hint'), 'info', Heroicon::OutlinedCommandLine),
            $this->kpi(__('admin.stats.api_errors_today'), $this->apiErrorsToday(), __('admin.stats.kpi_api_errors_today_hint'), $this->apiErrorsToday() > 0 ? 'danger' : 'success', Heroicon::OutlinedExclamationTriangle),
        ];
    }

    public function serverStatusCards(): array
    {
        return [
            $this->kpi(__('admin.stats.last_ping'), $this->formatDateTime($this->latestPingAt()), __('admin.stats.last_ping_hint'), $this->latestPingAt() ? 'success' : 'gray', Heroicon::OutlinedSignal),
            $this->kpi(__('admin.stats.latest_roll_received'), $this->formatDateTime($this->latestRollAt()), __('admin.stats.latest_roll_received_hint'), $this->latestRollAt() ? 'warning' : 'gray', Heroicon::OutlinedCube),
            $this->kpi(__('admin.stats.active_clients'), $this->activeClientsCount(), __('admin.stats.active_clients_hint'), $this->activeClientsCount() > 0 ? 'success' : 'gray', Heroicon::OutlinedComputerDesktop),
            $this->kpi(__('admin.stats.latest_api_error'), $this->formatDateTime($this->latestApiErrorAt()), __('admin.stats.latest_api_error_hint'), $this->latestApiErrorAt() ? 'danger' : 'success', Heroicon::OutlinedShieldExclamation),
        ];
    }

    public function environmentName(): string
    {
        return (string) config('app.env', 'production');
    }

    public function apiStatusLabel(): string
    {
        return __('admin.stats.api_online');
    }

    public function latestActivityAt(): mixed
    {
        return collect([
            $this->latestPingAt(),
            $this->latestRollAt(),
            $this->sessionsQuery(false)->max('last_activity_at'),
            $this->usersQuery()->max('last_seen_at'),
        ])
            ->filter()
            ->sort()
            ->last();
    }

    public function latestClientName(): string
    {
        $activityQuery = $this->clientActivityQuery(false);

        if (! $activityQuery) {
            return __('admin.common.empty');
        }

        return (string) ((clone $activityQuery)->latest('occurred_at')->value('client') ?: __('admin.common.empty'));
    }

    public function latestGameName(): string
    {
        $activityQuery = $this->clientActivityQuery(false);

        if ($activityQuery) {
            $activity = (clone $activityQuery)
                ->with('game:id,name')
                ->latest('occurred_at')
                ->first();

            if ($activity) {
                return (string) ($activity->game?->name ?? $activity->game_code ?? __('admin.common.empty'));
            }
        }

        $roll = $this->diceRollsQuery(false)
            ->with(['game:id,name', 'session.game:id,name', 'session:id,game_id'])
            ->latest('rolled_at')
            ->first();

        return (string) ($roll?->game?->name ?? $roll?->session?->game?->name ?? __('admin.common.empty'));
    }

    public function activityTrendChart(): array
    {
        $rolls = $this->dailyCounts($this->diceRollsQuery(false), 'dice_rolls.rolled_at');
        $sessions = $this->dailyCounts($this->sessionsQuery(false), 'game_sessions.created_at');
        $clientActivity = $this->clientActivityQuery(false)
            ? $this->dailyCounts($this->clientActivityQuery(false), 'client_activity_logs.occurred_at')
            : collect();

        $labels = $this->periodDays === 'all'
            ? $rolls->pluck('label')->merge($sessions->pluck('label'))->merge($clientActivity->pluck('label'))->unique()->sort()->values()
            : $rolls->pluck('label');

        $rollsByLabel = $rolls->keyBy('label');
        $sessionsByLabel = $sessions->keyBy('label');
        $clientActivityByLabel = $clientActivity->keyBy('label');

        $datasets = [
            [
                'label' => __('admin.stats.dice_rolls_by_day'),
                'data' => $labels->map(fn (string $label): int => (int) data_get($rollsByLabel->get($label), 'value', 0))->values()->all(),
            ],
            [
                'label' => __('admin.stats.sessions_by_day'),
                'data' => $labels->map(fn (string $label): int => (int) data_get($sessionsByLabel->get($label), 'value', 0))->values()->all(),
            ],
        ];

        if ($this->hasClientActivityLogsTable()) {
            $datasets[] = [
                'label' => __('admin.stats.client_activity'),
                'data' => $labels->map(fn (string $label): int => (int) data_get($clientActivityByLabel->get($label), 'value', 0))->values()->all(),
            ];
        }

        return $this->multiLineChart($labels, $datasets);
    }

    public function sessionsByStatusChart(): array
    {
        return $this->doughnutChart(
            $this->sessionsQuery()
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->orderByDesc('total')
                ->get()
                ->map(fn (GameSession $session): array => [
                    'label' => __("admin.status.sessions.{$session->status}"),
                    'value' => (int) $session->total,
                ]),
        );
    }

    public function latestClientActivities(): Collection
    {
        $query = $this->clientActivityQuery(false);

        if (! $query) {
            return collect();
        }

        return $query
            ->with(['user:id,email', 'game:id,name,code', 'session:id,uuid'])
            ->latest('occurred_at')
            ->limit(10)
            ->get();
    }

    public function latestPings(): Collection
    {
        $query = $this->clientActivityQuery(false);

        if (! $query) {
            return collect();
        }

        return $query
            ->with(['user:id,email', 'game:id,name,code', 'session:id,uuid'])
            ->where('endpoint', '/api/v1/me/ping')
            ->latest('occurred_at')
            ->limit(8)
            ->get();
    }

    public function latestDiceRolls(): Collection
    {
        return $this->diceRollsQuery(false)
            ->with(['game:id,name', 'session.game:id,name', 'session:id,uuid,game_id', 'user:id,email'])
            ->latest('rolled_at')
            ->limit(10)
            ->get();
    }

    public function countryDistribution(): Collection
    {
        if (! Schema::hasColumn('player_profiles', 'country')) {
            return collect();
        }

        $query = PlayerProfile::query()
            ->join('users', 'users.id', '=', 'player_profiles.user_id')
            ->whereNotNull('player_profiles.country')
            ->where('player_profiles.country', '!=', '')
            ->when(! $this->includeDemoData, fn ($query) => $this->applyDemoFilter($query, 'player_profiles.metadata'));

        $total = (clone $query)->count();

        return $query
            ->selectRaw('player_profiles.country as country, COUNT(*) as users_count, MAX(users.last_seen_at) as latest_activity')
            ->groupBy('player_profiles.country')
            ->orderByDesc('users_count')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => [
                'country' => $row->country,
                'users_count' => (int) $row->users_count,
                'percentage' => $this->percent((int) $row->users_count, $total),
                'percentage_value' => $total > 0 ? ((int) $row->users_count / $total) * 100 : 0,
                'latest_activity' => $row->latest_activity,
            ]);
    }

    public function statusCodeColor(?int $statusCode): string
    {
        return match (true) {
            $statusCode === null => 'gray',
            $statusCode >= 500 => 'danger',
            $statusCode >= 400 => 'warning',
            $statusCode >= 300 => 'info',
            default => 'success',
        };
    }

    private function diceRollsQuery(bool $includePeriod = true)
    {
        $query = $this->applyDemoFilter(DiceRoll::query());

        return $includePeriod ? $this->applyPeriod($query, 'dice_rolls.rolled_at') : $query;
    }

    private function sessionsQuery(bool $includePeriod = true)
    {
        $query = $this->applyDemoFilter(GameSession::query(), 'game_sessions.metadata');

        return $includePeriod ? $this->applyPeriod($query, 'game_sessions.created_at') : $query;
    }

    private function usersQuery()
    {
        $query = User::query();

        if (! $this->includeDemoData) {
            $query->whereDoesntHave('playerProfile', fn ($profileQuery) => $profileQuery->where('metadata->is_demo', true));
        }

        return $query;
    }

    private function clientActivityQuery(bool $includePeriod = true)
    {
        if (! $this->hasClientActivityLogsTable()) {
            return null;
        }

        $query = $this->applyDemoFilter(ClientActivityLog::query(), 'client_activity_logs.metadata');

        return $includePeriod ? $this->applyPeriod($query, 'client_activity_logs.occurred_at') : $query;
    }

    private function apiTestQuery(bool $includePeriod = true)
    {
        if (! Schema::hasTable('api_test_logs')) {
            return null;
        }

        $query = ApiTestLog::query();

        return $includePeriod ? $this->applyPeriod($query, 'api_test_logs.executed_at') : $query;
    }

    private function clientActivityToday(): int
    {
        $activityQuery = $this->clientActivityQuery(false);
        $apiTestQuery = $this->apiTestQuery(false);

        return ($activityQuery ? (clone $activityQuery)->whereDate('occurred_at', today())->count() : 0)
            + ($apiTestQuery ? (clone $apiTestQuery)->whereDate('executed_at', today())->count() : 0);
    }

    private function apiErrorsToday(): int
    {
        $activityQuery = $this->clientActivityQuery(false);
        $apiTestQuery = $this->apiTestQuery(false);

        return ($activityQuery ? (clone $activityQuery)->whereDate('occurred_at', today())->where('status_code', '>=', 400)->count() : 0)
            + ($apiTestQuery ? (clone $apiTestQuery)->whereDate('executed_at', today())->where('response_status', '>=', 400)->count() : 0);
    }

    private function latestPingAt(): mixed
    {
        $activityQuery = $this->clientActivityQuery(false);

        return $activityQuery ? (clone $activityQuery)->where('endpoint', '/api/v1/me/ping')->max('occurred_at') : null;
    }

    private function latestRollAt(): mixed
    {
        return $this->diceRollsQuery(false)->max('rolled_at');
    }

    private function latestApiErrorAt(): mixed
    {
        $activityQuery = $this->clientActivityQuery(false);
        $apiTestQuery = $this->apiTestQuery(false);

        return collect([
            $activityQuery ? (clone $activityQuery)->where('status_code', '>=', 400)->max('occurred_at') : null,
            $apiTestQuery ? (clone $apiTestQuery)->where('response_status', '>=', 400)->max('executed_at') : null,
        ])
            ->filter()
            ->sort()
            ->last();
    }

    private function activeClientsCount(): int
    {
        $activityQuery = $this->clientActivityQuery(false);

        return $activityQuery
            ? (clone $activityQuery)
                ->where('occurred_at', '>=', now()->subMinutes(5))
                ->whereNotNull('client')
                ->distinct('client')
                ->count('client')
            : 0;
    }

    private function hasClientActivityLogsTable(): bool
    {
        return Schema::hasTable('client_activity_logs');
    }
}
