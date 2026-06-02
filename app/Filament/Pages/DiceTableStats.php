<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsStatDashboards;
use App\Models\DiceRoll;
use App\Models\GameSession;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DiceTableStats extends Page
{
    use BuildsStatDashboards;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCubeTransparent;

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.dice-table-stats';

    public ?string $selectedCombinationName = null;

    public ?string $selectedUserId = null;

    public ?string $selectedSessionUuid = null;

    public string $periodDays = '30';

    public bool $includeDemoData = false;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.stats');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.dice_table_stats.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.pages.dice_table_stats.title');
    }

    public function combinationOptions(): array
    {
        return collect($this->combinationKeys())
            ->mapWithKeys(fn (string $combination): array => [
                $combination => __("admin.combinations.{$combination}"),
            ])
            ->all();
    }

    public function userOptions(): array
    {
        return User::query()
            ->whereHas('diceRolls', fn ($query) => $query
                ->where('dice_type', 'poker')
                ->where(function ($query): void {
                    if ($this->diceRollsHaveGameId()) {
                        $query->whereHas('game', fn ($gameQuery) => $gameQuery->where('code', 'dice-table'));
                    }

                    $query->orWhereHas('session.game', fn ($gameQuery) => $gameQuery->where('code', 'dice-table'));
                }))
            ->orderBy('email')
            ->limit(100)
            ->pluck('email', 'id')
            ->mapWithKeys(fn (string $email, int $id): array => [(string) $id => $email])
            ->all();
    }

    public function sessionOptions(): array
    {
        return GameSession::query()
            ->whereHas('game', fn ($query) => $query->where('code', 'dice-table'))
            ->latest('last_activity_at')
            ->limit(100)
            ->pluck('uuid', 'uuid')
            ->all();
    }

    public function dashboardKpis(): array
    {
        $base = $this->diceTableRollsQuery();

        return [
            $this->kpi(__('admin.stats.total_dice_table_rolls'), (clone $base)->count(), __('admin.stats.kpi_dice_table_total_hint'), 'gray', Heroicon::OutlinedCubeTransparent),
            $this->kpi(__('admin.stats.poker_rolls_today'), (clone $base)->whereDate('rolled_at', today())->count(), __('admin.stats.kpi_poker_today_hint'), 'info', Heroicon::OutlinedCalendarDays),
            $this->kpi(__('admin.stats.poker_rolls_this_week'), (clone $base)->where('rolled_at', '>=', now()->startOfWeek())->count(), __('admin.stats.kpi_poker_week_hint'), 'info', Heroicon::OutlinedCalendarDateRange),
            $this->kpi(__('admin.stats.most_common_combination'), $this->mostCommonCombination(), __('admin.stats.kpi_common_combination_hint'), 'success', Heroicon::OutlinedTrophy),
            $this->kpi(__('admin.stats.pair_count'), $this->combinationCount('pair'), __('admin.stats.kpi_pair_hint'), 'warning', Heroicon::OutlinedSquare2Stack),
            $this->kpi(__('admin.stats.two_pair_count'), $this->combinationCount('two_pair'), __('admin.stats.kpi_two_pair_hint'), 'warning', Heroicon::OutlinedSquares2x2),
            $this->kpi(__('admin.stats.full_house_count'), $this->combinationCount('full_house'), __('admin.stats.kpi_full_house_hint'), 'info', Heroicon::OutlinedHome),
            $this->kpi(__('admin.stats.five_of_a_kind_count'), $this->combinationCount('five_of_a_kind'), __('admin.stats.kpi_five_kind_hint'), 'danger', Heroicon::OutlinedFire),
        ];
    }

    public function rollsByDayChart(): array
    {
        return $this->lineChart(
            __('admin.stats.dice_table_rolls_by_day'),
            $this->dailyCounts($this->diceTableRollsQuery(), 'dice_rolls.rolled_at'),
            '#0ea5e9',
        );
    }

    public function combinationDistributionChart(): array
    {
        return $this->doughnutChart($this->combinationCounts()->map(fn (array $row): array => [
            'label' => __("admin.combinations.{$row['combination_name']}"),
            'value' => $row['total'],
        ]));
    }

    public function topUsersChart(): array
    {
        return $this->barChart(
            __('admin.stats.top_dice_table_users'),
            $this->topUsers()->map(fn (array $row): array => [
                'label' => $row['user'],
                'value' => $row['total_rolls'],
            ]),
            '#22c55e',
        );
    }

    public function combinationTrendChart(): array
    {
        $labels = $this->dailyCounts($this->diceTableRollsQuery(), 'dice_rolls.rolled_at')->pluck('label');

        if ($labels->isEmpty()) {
            return $this->multiLineChart(collect(), []);
        }

        $topCombinations = $this->combinationCounts()
            ->filter(fn (array $row): bool => $row['total'] > 0)
            ->take(4)
            ->pluck('combination_name');

        $datasets = $topCombinations->map(function (string $combination) use ($labels): array {
            $rows = $this->dailyCounts(
                $this->diceTableRollsQuery()->where('combination_name', $combination),
                'dice_rolls.rolled_at',
            )->keyBy('label');

            return [
                'label' => __("admin.combinations.{$combination}"),
                'data' => $labels->map(fn (string $label): int => (int) data_get($rows->get($label), 'value', 0))->values()->all(),
            ];
        })->values()->all();

        return $this->multiLineChart($labels, $datasets);
    }

    public function combinationCounts(): Collection
    {
        $total = $this->diceTableRollsQuery()->count();

        if ($total === 0) {
            return collect();
        }

        $counts = $this->diceTableRollsQuery()
            ->select('combination_name', DB::raw('COUNT(*) as total'), DB::raw('MAX(rolled_at) as latest_occurrence'))
            ->groupBy('combination_name')
            ->orderByDesc('total')
            ->get()
            ->keyBy('combination_name');

        return collect($this->combinationKeys())
            ->map(function (string $combination) use ($counts, $total): array {
                $row = $counts->get($combination);
                $count = (int) ($row?->total ?? 0);

                return [
                    'combination_name' => $combination,
                    'total' => $count,
                    'percentage' => $this->percent($count, $total),
                    'latest_occurrence' => $row?->latest_occurrence,
                ];
            })
            ->sortByDesc('total')
            ->values();
    }

    public function latestRolls(): Collection
    {
        return $this->diceTableRollsQuery()
            ->with(['session:id,uuid', 'user:id,email'])
            ->latest('rolled_at')
            ->limit(15)
            ->get();
    }

    public function topUsers(): Collection
    {
        $query = DB::table('dice_rolls')
            ->leftJoin('game_sessions', 'game_sessions.id', '=', 'dice_rolls.game_session_id')
            ->leftJoin('games as session_games', 'session_games.id', '=', 'game_sessions.game_id')
            ->leftJoin('users', 'users.id', '=', 'dice_rolls.user_id')
            ->leftJoin('player_profiles', 'player_profiles.user_id', '=', 'users.id')
            ->where('dice_rolls.dice_type', 'poker')
            ->when($this->periodStart(), fn ($query, $start) => $query->where('dice_rolls.rolled_at', '>=', $start))
            ->when(! $this->includeDemoData, fn ($query) => $this->applyDemoFilter($query, 'dice_rolls.metadata'))
            ->when($this->selectedCombinationName, fn ($query) => $query->where('dice_rolls.combination_name', $this->selectedCombinationName))
            ->when($this->selectedUserId, fn ($query) => $query->where('dice_rolls.user_id', $this->selectedUserId))
            ->when($this->selectedSessionUuid, fn ($query) => $query->where('game_sessions.uuid', $this->selectedSessionUuid))
            ->selectRaw('
                dice_rolls.user_id as user_id,
                COALESCE(player_profiles.display_name, users.email, ?) as user,
                COUNT(*) as total_rolls,
                MAX(dice_rolls.rolled_at) as latest_roll
            ', [__('admin.common.guest')])
            ->groupBy('dice_rolls.user_id', 'user')
            ->orderByDesc('total_rolls')
            ->limit(10);

        if ($this->diceRollsHaveGameId()) {
            $query
                ->leftJoin('games as direct_games', 'direct_games.id', '=', 'dice_rolls.game_id')
                ->where(fn ($query) => $query
                    ->where('session_games.code', 'dice-table')
                    ->orWhere('direct_games.code', 'dice-table'));
        } else {
            $query->where('session_games.code', 'dice-table');
        }

        return $query->get()
            ->map(fn ($row): array => [
                'user' => $row->user,
                'total_rolls' => (int) $row->total_rolls,
                'most_common_combination' => $row->user_id ? $this->mostCommonCombinationForUser((int) $row->user_id) : __('admin.common.empty'),
                'latest_roll' => $row->latest_roll,
            ]);
    }

    public function topSessions(): Collection
    {
        return DB::table('dice_rolls')
            ->join('game_sessions', 'game_sessions.id', '=', 'dice_rolls.game_session_id')
            ->join('games', 'games.id', '=', 'game_sessions.game_id')
            ->leftJoin('game_participants', 'game_participants.game_session_id', '=', 'game_sessions.id')
            ->where('games.code', 'dice-table')
            ->where('dice_rolls.dice_type', 'poker')
            ->when($this->periodStart(), fn ($query, $start) => $query->where('dice_rolls.rolled_at', '>=', $start))
            ->when(! $this->includeDemoData, fn ($query) => $this->applyDemoFilter($query, 'dice_rolls.metadata'))
            ->when($this->selectedCombinationName, fn ($query) => $query->where('dice_rolls.combination_name', $this->selectedCombinationName))
            ->when($this->selectedUserId, fn ($query) => $query->where('dice_rolls.user_id', $this->selectedUserId))
            ->when($this->selectedSessionUuid, fn ($query) => $query->where('game_sessions.uuid', $this->selectedSessionUuid))
            ->selectRaw('
                game_sessions.uuid as session_uuid,
                COUNT(DISTINCT game_participants.id) as participants,
                COUNT(DISTINCT dice_rolls.id) as total_rolls,
                MAX(game_sessions.last_activity_at) as latest_activity
            ')
            ->groupBy('game_sessions.uuid')
            ->orderByDesc('total_rolls')
            ->limit(10)
            ->get();
    }

    private function diceTableRollsQuery()
    {
        $query = $this->applyDemoFilter(DiceRoll::query())
            ->where('dice_type', 'poker')
            ->where(function ($query): void {
                if ($this->diceRollsHaveGameId()) {
                    $query->whereHas('game', fn ($gameQuery) => $gameQuery->where('code', 'dice-table'));
                }

                $query->orWhereHas('session.game', fn ($gameQuery) => $gameQuery->where('code', 'dice-table'));
            })
            ->when($this->selectedCombinationName, fn ($query) => $query->where('combination_name', $this->selectedCombinationName))
            ->when($this->selectedUserId, fn ($query) => $query->where('user_id', $this->selectedUserId))
            ->when($this->selectedSessionUuid, fn ($query) => $query->whereHas('session', fn ($sessionQuery) => $sessionQuery->where('uuid', $this->selectedSessionUuid)));

        return $this->applyPeriod($query, 'dice_rolls.rolled_at');
    }

    private function mostCommonCombination(): string
    {
        $combination = $this->diceTableRollsQuery()
            ->select('combination_name', DB::raw('COUNT(*) as total'))
            ->whereNotNull('combination_name')
            ->groupBy('combination_name')
            ->orderByDesc('total')
            ->value('combination_name');

        return $combination ? __("admin.combinations.{$combination}") : __('admin.common.empty');
    }

    private function mostCommonCombinationForUser(int $userId): string
    {
        $combination = $this->diceTableRollsQuery()
            ->where('user_id', $userId)
            ->select('combination_name', DB::raw('COUNT(*) as total'))
            ->whereNotNull('combination_name')
            ->groupBy('combination_name')
            ->orderByDesc('total')
            ->value('combination_name');

        return $combination ? __("admin.combinations.{$combination}") : __('admin.common.empty');
    }

    private function combinationCount(string $combination): int
    {
        return $this->diceTableRollsQuery()
            ->where('combination_name', $combination)
            ->count();
    }

    private function combinationKeys(): array
    {
        return [
            'high_card',
            'pair',
            'two_pair',
            'three_of_a_kind',
            'straight',
            'full_house',
            'four_of_a_kind',
            'five_of_a_kind',
        ];
    }
}
