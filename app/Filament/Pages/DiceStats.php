<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsStatDashboards;
use App\Models\DiceRoll;
use App\Models\Game;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DiceStats extends Page
{
    use BuildsStatDashboards;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?int $navigationSort = 88;

    protected string $view = 'filament.pages.dice-stats';

    public ?string $selectedGameId = null;

    public ?string $selectedDiceType = null;

    public ?string $selectedSides = null;

    public string $periodDays = '30';

    public bool $includeDemoData = false;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.stats');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.dice_stats.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.pages.dice_stats.title');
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

    public function diceTypeOptions(): array
    {
        return DiceRoll::query()
            ->whereNotNull('dice_type')
            ->distinct()
            ->orderBy('dice_type')
            ->pluck('dice_type', 'dice_type')
            ->all();
    }

    public function sidesOptions(): array
    {
        return DiceRoll::query()
            ->whereNotNull('dice_sides')
            ->distinct()
            ->orderBy('dice_sides')
            ->pluck('dice_sides', 'dice_sides')
            ->mapWithKeys(fn (int $sides): array => [(string) $sides => (string) $sides])
            ->all();
    }

    public function dashboardKpis(): array
    {
        $base = $this->diceRollsQuery();

        return [
            $this->kpi(__('admin.widgets.total_dice_rolls'), (clone $base)->count(), __('admin.stats.kpi_total_rolls_hint'), 'gray', Heroicon::OutlinedCube),
            $this->kpi(__('admin.widgets.dice_rolls_today'), (clone $base)->whereDate('rolled_at', today())->count(), __('admin.stats.kpi_rolls_today_hint'), 'info', Heroicon::OutlinedCalendarDays),
            $this->kpi(__('admin.widgets.dice_rolls_this_week'), (clone $base)->where('rolled_at', '>=', now()->startOfWeek())->count(), __('admin.stats.kpi_rolls_week_hint'), 'info', Heroicon::OutlinedCalendarDateRange),
            $this->kpi(__('admin.stats.numeric_rolls'), (clone $base)->where(fn ($query) => $query->whereNull('dice_type')->orWhere('dice_type', '!=', 'poker'))->count(), __('admin.stats.kpi_numeric_rolls_hint'), 'success', Heroicon::OutlinedHashtag),
            $this->kpi(__('admin.stats.poker_rolls'), (clone $base)->where('dice_type', 'poker')->count(), __('admin.stats.kpi_poker_rolls_hint'), 'warning', Heroicon::OutlinedSquares2x2),
            $this->kpi(__('admin.stats.total_dice_thrown'), (clone $base)->sum('dice_count'), __('admin.stats.kpi_total_dice_thrown_hint'), 'gray', Heroicon::OutlinedRectangleGroup),
            $this->kpi(__('admin.widgets.most_used_dice_type'), $this->mostUsedValue('dice_type'), __('admin.stats.kpi_most_used_type_hint'), 'info', Heroicon::OutlinedTag),
            $this->kpi(__('admin.stats.most_used_sides'), $this->mostUsedValue('dice_sides'), __('admin.stats.kpi_most_used_sides_hint'), 'info', Heroicon::OutlinedNumberedList),
        ];
    }

    public function rollsByDayChart(): array
    {
        return $this->lineChart(
            __('admin.stats.rolls_by_day'),
            $this->dailyCounts($this->diceRollsQuery(), 'dice_rolls.rolled_at'),
            '#0ea5e9',
        );
    }

    public function diceTypeDistributionChart(): array
    {
        return $this->doughnutChart($this->rollsByDiceType()->map(fn (array $row): array => [
            'label' => $row['dice_type'] ?: __('admin.common.empty'),
            'value' => $row['total'],
        ]));
    }

    public function sidesDistributionChart(): array
    {
        return $this->barChart(
            __('admin.stats.rolls_by_sides'),
            $this->rollsBySides()->map(fn (array $row): array => [
                'label' => (string) $row['sides'],
                'value' => $row['total'],
            ]),
            '#22c55e',
        );
    }

    public function diceCountDistributionChart(): array
    {
        return $this->barChart(
            __('admin.stats.rolls_by_dice_count'),
            $this->rollsByDiceCount(),
            '#8b5cf6',
        );
    }

    public function latestRolls(): Collection
    {
        return $this->diceRollsQuery()
            ->with(['game:id,name', 'session.game:id,name', 'session:id,uuid,game_id', 'user:id,email'])
            ->latest('rolled_at')
            ->limit(15)
            ->get();
    }

    public function topUsersByRolls(): Collection
    {
        return DB::table('dice_rolls')
            ->leftJoin('users', 'users.id', '=', 'dice_rolls.user_id')
            ->leftJoin('game_sessions', 'game_sessions.id', '=', 'dice_rolls.game_session_id')
            ->leftJoin('player_profiles', 'player_profiles.user_id', '=', 'users.id')
            ->selectRaw('
                dice_rolls.user_id as user_id,
                COALESCE(player_profiles.display_name, users.email, ?) as user,
                COUNT(*) as total_rolls,
                MAX(dice_rolls.rolled_at) as latest_roll
            ', [__('admin.common.guest')])
            ->when($this->periodStart(), fn ($query, $start) => $query->where('dice_rolls.rolled_at', '>=', $start))
            ->when(! $this->includeDemoData, fn ($query) => $this->applyDemoFilter($query, 'dice_rolls.metadata'))
            ->when($this->selectedGameId, fn ($query) => $this->applyDiceGameFilterToBuilder($query))
            ->when($this->selectedDiceType, fn ($query) => $query->where('dice_rolls.dice_type', $this->selectedDiceType))
            ->when($this->selectedSides, fn ($query) => $query->where('dice_rolls.dice_sides', $this->selectedSides))
            ->groupBy('dice_rolls.user_id', 'user')
            ->orderByDesc('total_rolls')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => [
                'user' => $row->user,
                'total_rolls' => (int) $row->total_rolls,
                'latest_roll' => $row->latest_roll,
                'most_used_type' => $row->user_id ? $this->mostUsedDiceTypeForUser((int) $row->user_id) : __('admin.common.empty'),
            ]);
    }

    public function rollsByDiceType(): Collection
    {
        $total = $this->diceRollsQuery()->count();

        return $this->diceRollsQuery()
            ->select('dice_type', DB::raw('COUNT(*) as total'), DB::raw('MAX(rolled_at) as latest_roll'))
            ->groupBy('dice_type')
            ->orderByDesc('total')
            ->get()
            ->map(fn (DiceRoll $roll): array => [
                'dice_type' => $roll->dice_type ?? __('admin.common.empty'),
                'total' => (int) $roll->total,
                'percentage' => $this->percent((int) $roll->total, $total),
                'latest_roll' => $roll->latest_roll,
            ]);
    }

    public function rollsBySides(): Collection
    {
        return $this->diceRollsQuery()
            ->select('dice_sides', DB::raw('COUNT(*) as total'), DB::raw('AVG(dice_count) as average_dice_count'), DB::raw('MAX(rolled_at) as latest_roll'))
            ->groupBy('dice_sides')
            ->orderByDesc('total')
            ->get()
            ->map(fn (DiceRoll $roll): array => [
                'sides' => $roll->dice_sides ?? __('admin.common.empty'),
                'total' => (int) $roll->total,
                'average_dice_count' => number_format((float) $roll->average_dice_count, 2),
                'latest_roll' => $roll->latest_roll,
            ]);
    }

    public function rollsByDiceCount(): Collection
    {
        return $this->diceRollsQuery()
            ->select('dice_count', DB::raw('COUNT(*) as total'))
            ->groupBy('dice_count')
            ->orderBy('dice_count')
            ->get()
            ->map(fn (DiceRoll $roll): array => [
                'label' => (string) ($roll->dice_count ?? __('admin.common.empty')),
                'value' => (int) $roll->total,
            ]);
    }

    private function diceRollsQuery()
    {
        $query = $this->applyDemoFilter(DiceRoll::query())
            ->when($this->selectedDiceType, fn ($query) => $query->where('dice_type', $this->selectedDiceType))
            ->when($this->selectedSides, fn ($query) => $query->where('dice_sides', $this->selectedSides));
        $this->applyDiceGameFilter($query, $this->selectedGameId);

        return $this->applyPeriod($query, 'dice_rolls.rolled_at');
    }

    private function applyDiceGameFilterToBuilder($query)
    {
        return $query->where(function ($query): void {
            if ($this->diceRollsHaveGameId()) {
                $query->where('dice_rolls.game_id', $this->selectedGameId);
            }

            $query->orWhere('game_sessions.game_id', $this->selectedGameId);
        });
    }

    private function mostUsedValue(string $column): string
    {
        $value = $this->diceRollsQuery()
            ->select($column, DB::raw('COUNT(*) as total'))
            ->whereNotNull($column)
            ->groupBy($column)
            ->orderByDesc('total')
            ->value($column);

        return filled($value) ? (string) $value : __('admin.common.empty');
    }

    private function mostUsedDiceTypeForUser(int $userId): string
    {
        $value = $this->diceRollsQuery()
            ->where('user_id', $userId)
            ->select('dice_type', DB::raw('COUNT(*) as total'))
            ->whereNotNull('dice_type')
            ->groupBy('dice_type')
            ->orderByDesc('total')
            ->value('dice_type');

        return filled($value) ? (string) $value : __('admin.common.empty');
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
