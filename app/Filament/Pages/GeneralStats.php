<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsStatDashboards;
use App\Models\ApiTestLog;
use App\Models\ClientActivityLog;
use App\Models\DiceRoll;
use App\Models\Game;
use App\Models\GameSession;
use App\Models\PlayerProfile;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GeneralStats extends Page
{
    use BuildsStatDashboards;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 80;

    protected string $view = 'filament.pages.general-stats';

    public string $periodDays = '14';

    public ?string $selectedGameId = null;

    public bool $includeDemoData = false;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.stats');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.general_stats.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.pages.general_stats.title');
    }

    public function mount(): void
    {
        $this->selectedGameId = $this->gameIdFromRequest();
    }

    public function gameOptions(): array
    {
        return Game::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn (string $name, int $id): array => [(string) $id => $name])
            ->all();
    }

    public function dashboardKpis(): array
    {
        $usersQuery = $this->usersQuery()
            ->when($this->selectedGameId, fn ($query) => $query->where('current_game_id', $this->selectedGameId));
        $sessionsQuery = $this->sessionsQuery(false);
        $diceRollsQuery = $this->diceRollsQuery(false);

        return [
            $this->kpi(__('admin.widgets.total_users'), (clone $usersQuery)->count(), __('admin.stats.kpi_total_users_hint'), 'info', Heroicon::OutlinedUsers),
            $this->kpi(__('admin.widgets.users_online'), (clone $usersQuery)->where('last_seen_at', '>=', now()->subMinutes(5))->count(), __('admin.stats.kpi_users_online_hint'), 'success', Heroicon::OutlinedSignal),
            $this->kpi(__('admin.widgets.new_users_today'), $this->usersQuery()->whereDate('created_at', today())->count(), __('admin.stats.kpi_new_users_today_hint'), 'info', Heroicon::OutlinedUserPlus),
            $this->kpi(__('admin.widgets.active_games'), Game::query()->when($this->selectedGameId, fn ($query) => $query->whereKey($this->selectedGameId))->where('is_active', true)->count(), __('admin.stats.kpi_active_games_hint'), 'success', Heroicon::OutlinedPuzzlePiece),
            $this->kpi(__('admin.widgets.active_sessions'), (clone $sessionsQuery)->where('status', GameSession::STATUS_ACTIVE)->count(), __('admin.stats.kpi_active_sessions_hint'), 'success', Heroicon::OutlinedPlayCircle),
            $this->kpi(__('admin.widgets.total_dice_rolls'), (clone $diceRollsQuery)->count(), __('admin.stats.kpi_total_rolls_hint'), 'gray', Heroicon::OutlinedCube),
            $this->kpi(__('admin.widgets.dice_rolls_today'), (clone $diceRollsQuery)->whereDate('rolled_at', today())->count(), __('admin.stats.kpi_rolls_today_hint'), 'warning', Heroicon::OutlinedBolt),
            $this->kpi(__('admin.stats.api_calls_today'), $this->apiCallsToday(), __('admin.stats.kpi_api_calls_today_hint'), 'info', Heroicon::OutlinedCommandLine),
        ];
    }

    public function usersByDayChart(): array
    {
        return $this->lineChart(
            __('admin.stats.new_users_by_day'),
            $this->dailyCounts($this->usersQuery(), 'users.created_at'),
            '#0ea5e9',
        );
    }

    public function diceRollsByDayChart(): array
    {
        return $this->barChart(
            __('admin.stats.dice_rolls_by_day'),
            $this->dailyCounts($this->diceRollsQuery(false), 'dice_rolls.rolled_at'),
            '#f59e0b',
        );
    }

    public function sessionsByStatusChart(): array
    {
        return $this->doughnutChart($this->sessionsByStatusRows());
    }

    public function activityByGameChart(): array
    {
        return $this->barChart(
            __('admin.stats.activity_by_game'),
            $this->mostActiveGames()
                ->map(fn ($row): array => [
                    'label' => $row->game,
                    'value' => (int) $row->sessions_count + (int) $row->dice_rolls_count,
                ]),
            '#22c55e',
        );
    }

    public function latestUsers(): Collection
    {
        return $this->usersQuery()
            ->with('playerProfile:id,user_id,display_name')
            ->when($this->selectedGameId, fn ($query) => $query->where('current_game_id', $this->selectedGameId))
            ->latest()
            ->limit(10)
            ->get(['id', 'name', 'email', 'created_at', 'last_seen_at']);
    }

    public function latestDiceRolls(): Collection
    {
        return $this->diceRollsQuery()
            ->with(['game:id,name', 'session.game:id,name', 'session:id,uuid,game_id', 'user:id,email'])
            ->latest('rolled_at')
            ->limit(10)
            ->get();
    }

    public function mostActiveGames(): Collection
    {
        $sessions = DB::table('game_sessions')
            ->selectRaw('game_id, COUNT(*) as sessions_count, MAX(last_activity_at) as latest_session_activity')
            ->when($this->periodStart(), fn ($query, $start) => $query->where('created_at', '>=', $start))
            ->when(! $this->includeDemoData, fn ($query) => $this->applyDemoFilter($query))
            ->groupBy('game_id');

        $rollGameColumn = $this->diceRollsHaveGameId()
            ? 'COALESCE(dice_rolls.game_id, game_sessions.game_id)'
            : 'game_sessions.game_id';

        $rolls = DB::table('dice_rolls')
            ->leftJoin('game_sessions', 'game_sessions.id', '=', 'dice_rolls.game_session_id')
            ->selectRaw("{$rollGameColumn} as game_id, COUNT(DISTINCT dice_rolls.id) as dice_rolls_count, MAX(dice_rolls.rolled_at) as latest_roll_activity")
            ->whereRaw("{$rollGameColumn} IS NOT NULL")
            ->when($this->periodStart(), fn ($query, $start) => $query->where('dice_rolls.rolled_at', '>=', $start))
            ->when(! $this->includeDemoData, fn ($query) => $this->applyDemoFilter($query, 'dice_rolls.metadata'))
            ->groupBy(DB::raw($rollGameColumn));

        $activeUsers = DB::table('game_participants')
            ->join('game_sessions', 'game_sessions.id', '=', 'game_participants.game_session_id')
            ->selectRaw('game_sessions.game_id as game_id, COUNT(DISTINCT game_participants.user_id) as active_users')
            ->when($this->periodStart(), fn ($query, $start) => $query->where('game_sessions.created_at', '>=', $start))
            ->when(! $this->includeDemoData, fn ($query) => $this->applyDemoFilter($query, 'game_sessions.metadata'))
            ->groupBy('game_sessions.game_id');

        return DB::table('games')
            ->leftJoinSub($sessions, 'session_stats', 'session_stats.game_id', '=', 'games.id')
            ->leftJoinSub($rolls, 'roll_stats', 'roll_stats.game_id', '=', 'games.id')
            ->leftJoinSub($activeUsers, 'active_user_stats', 'active_user_stats.game_id', '=', 'games.id')
            ->selectRaw('
                games.name as game,
                COALESCE(session_stats.sessions_count, 0) as sessions_count,
                COALESCE(roll_stats.dice_rolls_count, 0) as dice_rolls_count,
                COALESCE(active_user_stats.active_users, 0) as active_users,
                COALESCE(roll_stats.latest_roll_activity, session_stats.latest_session_activity) as latest_activity
            ')
            ->when($this->selectedGameId, fn ($query) => $query->where('games.id', $this->selectedGameId))
            ->orderByDesc('dice_rolls_count')
            ->orderByDesc('sessions_count')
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
            ->when(! $this->includeDemoData, fn ($query) => $this->applyDemoFilter($query, 'player_profiles.metadata'))
            ->when($this->selectedGameId, fn ($query) => $query->where('users.current_game_id', $this->selectedGameId));

        $total = (clone $query)->count();

        return $query
            ->selectRaw('player_profiles.country as country, COUNT(*) as users_count, MAX(users.last_seen_at) as latest_activity')
            ->groupBy('player_profiles.country')
            ->orderByDesc('users_count')
            ->limit(12)
            ->get()
            ->map(fn ($row): array => [
                'country' => $row->country,
                'users_count' => (int) $row->users_count,
                'percentage' => $this->percent((int) $row->users_count, $total),
                'percentage_value' => $total > 0 ? ((int) $row->users_count / $total) * 100 : 0,
                'latest_activity' => $row->latest_activity,
            ]);
    }

    public function userStatus(User $user): array
    {
        $online = $user->last_seen_at && $user->last_seen_at->greaterThanOrEqualTo(now()->subMinutes(5));

        return [
            'label' => $online ? __('admin.stats.online') : __('admin.stats.offline'),
            'color' => $online ? 'success' : 'gray',
        ];
    }

    private function sessionsByStatusRows(): Collection
    {
        return $this->sessionsQuery()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->get()
            ->map(fn (GameSession $session): array => [
                'label' => __("admin.status.sessions.{$session->status}"),
                'value' => (int) $session->total,
                'status' => $session->status,
            ]);
    }

    private function sessionsQuery(bool $includePeriod = true)
    {
        $query = $this->applyDemoFilter(GameSession::query())
            ->when($this->selectedGameId, fn ($query) => $query->where('game_id', $this->selectedGameId));

        return $includePeriod ? $this->applyPeriod($query, 'game_sessions.created_at') : $query;
    }

    private function diceRollsQuery(bool $includePeriod = true)
    {
        $query = $this->applyDemoFilter(DiceRoll::query());
        $this->applyDiceGameFilter($query, $this->selectedGameId);

        return $includePeriod ? $this->applyPeriod($query, 'dice_rolls.rolled_at') : $query;
    }

    private function usersQuery()
    {
        $query = User::query();

        if (! $this->includeDemoData) {
            $query->whereDoesntHave('playerProfile', fn ($profileQuery) => $profileQuery->where('metadata->is_demo', true));
        }

        return $query;
    }

    private function apiCallsToday(): int
    {
        $clientActivity = Schema::hasTable('client_activity_logs')
            ? ClientActivityLog::query()->whereDate('occurred_at', today())->count()
            : 0;

        $apiTests = Schema::hasTable('api_test_logs')
            ? ApiTestLog::query()->whereDate('executed_at', today())->count()
            : 0;

        return $clientActivity + $apiTests;
    }

    private function gameIdFromRequest(): ?string
    {
        $gameId = request('game_id');
        $gameCode = request('game');

        if (filled($gameId) && Game::query()->whereKey($gameId)->exists()) {
            return (string) $gameId;
        }

        if (filled($gameCode)) {
            $id = Game::query()->where('code', $gameCode)->value('id');

            return $id ? (string) $id : null;
        }

        return null;
    }
}
