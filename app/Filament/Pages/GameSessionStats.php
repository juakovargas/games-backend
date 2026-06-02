<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsStatDashboards;
use App\Models\Game;
use App\Models\GameMode;
use App\Models\GameParticipant;
use App\Models\GameSession;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GameSessionStats extends Page
{
    use BuildsStatDashboards;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?int $navigationSort = 85;

    protected string $view = 'filament.pages.game-session-stats';

    public ?string $selectedGameId = null;

    public ?string $selectedModeId = null;

    public ?string $selectedStatus = null;

    public string $periodDays = '30';

    public bool $includeDemoData = false;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.stats');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.game_session_stats.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.pages.game_session_stats.title');
    }

    public function mount(): void
    {
        $this->selectedGameId = $this->gameIdFromRequest();
    }

    public function updatedSelectedGameId(): void
    {
        $this->selectedModeId = null;
    }

    public function gameOptions(): array
    {
        return Game::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn (string $name, int $id): array => [(string) $id => $name])
            ->all();
    }

    public function modeOptions(): array
    {
        return GameMode::query()
            ->with('game:id,name')
            ->when($this->selectedGameId, fn ($query) => $query->where('game_id', $this->selectedGameId))
            ->orderBy('name')
            ->get(['id', 'game_id', 'name'])
            ->mapWithKeys(fn (GameMode $mode): array => [
                (string) $mode->id => ($mode->game?->name ? "{$mode->game->name} / " : '') . $mode->name,
            ])
            ->all();
    }

    public function statusOptions(): array
    {
        return collect(GameSession::STATUSES)
            ->mapWithKeys(fn (string $status): array => [$status => __("admin.status.sessions.{$status}")])
            ->all();
    }

    public function dashboardKpis(): array
    {
        $base = $this->sessionsBaseQuery();

        return [
            $this->kpi(__('admin.stats.total_sessions'), (clone $base)->count(), __('admin.stats.kpi_total_sessions_hint'), 'gray', Heroicon::OutlinedRectangleStack),
            $this->kpi(__('admin.widgets.waiting_sessions'), (clone $base)->where('status', GameSession::STATUS_WAITING)->count(), __('admin.stats.kpi_waiting_sessions_hint'), 'warning', Heroicon::OutlinedClock),
            $this->kpi(__('admin.widgets.active_sessions'), (clone $base)->where('status', GameSession::STATUS_ACTIVE)->count(), __('admin.stats.kpi_active_sessions_hint'), 'success', Heroicon::OutlinedPlayCircle),
            $this->kpi(__('admin.widgets.finished_sessions'), (clone $base)->where('status', GameSession::STATUS_FINISHED)->count(), __('admin.stats.kpi_finished_sessions_hint'), 'info', Heroicon::OutlinedCheckCircle),
            $this->kpi(__('admin.stats.cancelled_sessions'), (clone $base)->where('status', GameSession::STATUS_CANCELLED)->count(), __('admin.stats.kpi_cancelled_sessions_hint'), 'danger', Heroicon::OutlinedXCircle),
            $this->kpi(__('admin.stats.sessions_today'), $this->sessionsFilteredQuery(false)->whereDate('created_at', today())->count(), __('admin.stats.kpi_sessions_today_hint'), 'info', Heroicon::OutlinedCalendarDays),
            $this->kpi(__('admin.fields.participants'), $this->participantsCount(), __('admin.stats.kpi_participants_hint'), 'success', Heroicon::OutlinedUserGroup),
            $this->kpi(__('admin.stats.average_session_duration'), $this->formatDuration($this->averageSessionDurationSeconds()), __('admin.stats.kpi_average_duration_hint'), 'gray', Heroicon::OutlinedClock),
        ];
    }

    public function sessionsByDayChart(): array
    {
        return $this->lineChart(
            __('admin.stats.sessions_by_day'),
            $this->dailyCounts($this->sessionsFilteredQuery(), 'game_sessions.created_at'),
            '#0ea5e9',
        );
    }

    public function sessionsByStatusChart(): array
    {
        return $this->doughnutChart($this->sessionsByStatusRows());
    }

    public function sessionsByGameChart(): array
    {
        return $this->barChart(
            __('admin.stats.sessions_by_game'),
            $this->sessionsByGame()->map(fn ($row): array => [
                'label' => $row->game,
                'value' => (int) $row->total,
            ]),
            '#22c55e',
        );
    }

    public function sessionsByModeChart(): array
    {
        return $this->barChart(
            __('admin.stats.sessions_by_mode'),
            $this->sessionsByMode()->map(fn ($row): array => [
                'label' => $row->mode,
                'value' => (int) $row->total,
            ]),
            '#8b5cf6',
        );
    }

    public function sessionsByGame(): Collection
    {
        return $this->sessionAggregateQuery()
            ->join('games', 'games.id', '=', 'game_sessions.game_id')
            ->selectRaw('
                games.name as game,
                COUNT(*) as total,
                SUM(CASE WHEN game_sessions.status = ? THEN 1 ELSE 0 END) as waiting,
                SUM(CASE WHEN game_sessions.status = ? THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN game_sessions.status = ? THEN 1 ELSE 0 END) as finished,
                SUM(CASE WHEN game_sessions.status = ? THEN 1 ELSE 0 END) as cancelled
            ', [
                GameSession::STATUS_WAITING,
                GameSession::STATUS_ACTIVE,
                GameSession::STATUS_FINISHED,
                GameSession::STATUS_CANCELLED,
            ])
            ->groupBy('games.id', 'games.name')
            ->orderByDesc('total')
            ->limit(12)
            ->get();
    }

    public function sessionsByMode(): Collection
    {
        return $this->sessionAggregateQuery()
            ->leftJoin('game_modes', 'game_modes.id', '=', 'game_sessions.game_mode_id')
            ->join('games', 'games.id', '=', 'game_sessions.game_id')
            ->leftJoin('game_participants', 'game_participants.game_session_id', '=', 'game_sessions.id')
            ->selectRaw('
                games.name as game,
                COALESCE(game_modes.name, ?) as mode,
                COUNT(DISTINCT game_sessions.id) as total,
                COUNT(DISTINCT CASE WHEN game_sessions.status = ? THEN game_sessions.id END) as active,
                COUNT(DISTINCT CASE WHEN game_sessions.status = ? THEN game_sessions.id END) as finished,
                CASE
                    WHEN COUNT(DISTINCT game_sessions.id) = 0 THEN 0
                    ELSE COUNT(game_participants.id) / COUNT(DISTINCT game_sessions.id)
                END as average_participants
            ', [
                __('admin.common.empty'),
                GameSession::STATUS_ACTIVE,
                GameSession::STATUS_FINISHED,
            ])
            ->groupBy('games.name', 'game_modes.name')
            ->orderByDesc('total')
            ->limit(15)
            ->get();
    }

    public function latestSessions(): Collection
    {
        return $this->sessionsFilteredQuery()
            ->with(['game:id,name', 'mode:id,name', 'creator:id,name,email'])
            ->withCount('participants')
            ->latest('last_activity_at')
            ->latest()
            ->limit(15)
            ->get();
    }

    public function topSessionsByActivity(): Collection
    {
        return $this->sessionsFilteredQuery()
            ->with(['game:id,name', 'mode:id,name'])
            ->withCount(['participants', 'diceRolls'])
            ->orderByDesc('last_activity_at')
            ->limit(10)
            ->get();
    }

    public function sessionsByStatusRows(): Collection
    {
        return $this->sessionsBaseQuery()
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

    public function averageSessionDurationSeconds(): ?int
    {
        $durations = $this->sessionsBaseQuery()
            ->whereNotNull('started_at')
            ->whereNotNull('finished_at')
            ->get(['started_at', 'finished_at'])
            ->map(fn (GameSession $session): int => $session->started_at->diffInSeconds($session->finished_at));

        return $durations->isEmpty() ? null : (int) round($durations->avg());
    }

    private function participantsCount(): int
    {
        return GameParticipant::query()
            ->whereHas('session', fn ($query) => $this->applySessionFilters($query))
            ->count();
    }

    private function sessionsBaseQuery()
    {
        return $this->applySessionFilters(GameSession::query(), false);
    }

    private function sessionsFilteredQuery(bool $includeStatus = true)
    {
        return $this->applySessionFilters(GameSession::query(), $includeStatus);
    }

    private function sessionAggregateQuery()
    {
        return $this->applySessionFilters(DB::table('game_sessions'));
    }

    private function applySessionFilters($query, bool $includeStatus = true)
    {
        $this->applyPeriod($query, 'game_sessions.created_at');
        $this->applyDemoFilter($query, 'game_sessions.metadata');

        return $query
            ->when($this->selectedGameId, fn ($query) => $query->where('game_sessions.game_id', $this->selectedGameId))
            ->when($this->selectedModeId, fn ($query) => $query->where('game_sessions.game_mode_id', $this->selectedModeId))
            ->when($includeStatus && $this->selectedStatus, fn ($query) => $query->where('game_sessions.status', $this->selectedStatus));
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
