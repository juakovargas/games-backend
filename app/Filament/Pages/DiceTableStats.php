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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DiceTableStats extends Page
{
    use BuildsStatDashboards;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCubeTransparent;

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.dice-table-stats';

    public ?string $selectedGameModeCode = null;

    public ?string $selectedDiceType = null;

    public ?string $selectedDiceProfileCode = null;

    public ?string $selectedRollContext = null;

    public ?string $selectedCombinationName = null;

    public ?string $selectedUserId = null;

    public ?string $selectedSessionUuid = null;

    public string $selectedFreeRollState = '';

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

    public function updatedSelectedGameModeCode(): void
    {
        if (! $this->showPokerStats()) {
            $this->selectedCombinationName = null;
        }
    }

    public function gameModeOptions(): array
    {
        $resolvedRolls = $this->diceTableRollsBaseQuery()
            ->selectRaw($this->resolvedModeSql() . ' as resolved_mode_code');

        $codes = DB::query()
            ->fromSub($resolvedRolls, 'resolved_rolls')
            ->whereNotNull('resolved_mode_code')
            ->distinct()
            ->orderBy('resolved_mode_code')
            ->pluck('resolved_mode_code')
            ->filter()
            ->values();

        return collect(['dice_poker', 'dice_score', 'free_roll'])
            ->merge($codes)
            ->unique()
            ->mapWithKeys(fn (string $code): array => [$code => $this->gameModeLabel($code)])
            ->all();
    }

    public function diceTypeOptions(): array
    {
        return $this->columnOptions('dice_type', fn (?string $code): string => $this->diceTypeLabel($code));
    }

    public function diceProfileOptions(): array
    {
        if (! $this->hasDiceRollColumn('dice_profile_code')) {
            return [];
        }

        return $this->columnOptions('dice_profile_code');
    }

    public function rollContextOptions(): array
    {
        if (! $this->hasDiceRollColumn('roll_context')) {
            return [];
        }

        return $this->columnOptions('roll_context', fn (?string $code): string => $this->rollContextLabel($code));
    }

    public function freeRollOptions(): array
    {
        return [
            'free' => __('admin.stats.free_rolls_only'),
            'game' => __('admin.stats.game_rolls_only'),
        ];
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
            ->whereHas('diceRolls', fn (Builder $query) => $this->applyDiceTableScope($query))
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

    public function showPokerStats(): bool
    {
        return $this->selectedGameModeCode === 'dice_poker';
    }

    public function showModeSpecificPanel(): bool
    {
        return filled($this->selectedGameModeCode);
    }

    public function dashboardKpis(): array
    {
        $base = $this->diceTableRollsQuery();

        return [
            $this->kpi(__('admin.stats.total_dice_table_rolls'), (clone $base)->count(), __('admin.stats.kpi_dice_table_total_hint'), 'gray', Heroicon::OutlinedCubeTransparent),
            $this->kpi(__('admin.widgets.dice_rolls_today'), (clone $base)->whereDate('rolled_at', today())->count(), __('admin.stats.kpi_rolls_today_hint'), 'info', Heroicon::OutlinedCalendarDays),
            $this->kpi(__('admin.widgets.dice_rolls_this_week'), (clone $base)->where('rolled_at', '>=', now()->startOfWeek())->count(), __('admin.stats.kpi_rolls_week_hint'), 'info', Heroicon::OutlinedCalendarDateRange),
            $this->kpi(__('admin.stats.active_users'), (clone $base)->whereNotNull('user_id')->distinct('user_id')->count('user_id'), __('admin.stats.kpi_dice_table_active_users_hint'), 'success', Heroicon::OutlinedUserGroup),
            $this->kpi(__('admin.widgets.active_sessions'), (clone $base)->whereNotNull('game_session_id')->distinct('game_session_id')->count('game_session_id'), __('admin.stats.kpi_dice_table_active_sessions_hint'), 'warning', Heroicon::OutlinedRectangleStack),
            $this->kpi(__('admin.stats.most_used_game_mode'), $this->mostUsedGameMode(), __('admin.stats.kpi_most_used_game_mode_hint'), 'info', Heroicon::OutlinedPuzzlePiece),
            $this->kpi(__('admin.widgets.most_used_dice_type'), $this->mostUsedDiceType(), __('admin.stats.kpi_most_used_type_hint'), 'info', Heroicon::OutlinedTag),
            $this->kpi(__('admin.stats.free_roll_percentage'), $this->freeRollPercentage(), __('admin.stats.kpi_free_roll_percentage_hint'), 'success', Heroicon::OutlinedBolt),
        ];
    }

    public function pokerKpis(): array
    {
        if (! $this->showPokerStats()) {
            return [];
        }

        return [
            $this->kpi(__('admin.stats.most_common_combination'), $this->mostCommonCombination(), __('admin.stats.kpi_common_combination_hint'), 'success', Heroicon::OutlinedTrophy),
            $this->kpi(__('admin.stats.rarest_combination'), $this->rarestCombination(), __('admin.stats.kpi_rarest_combination_hint'), 'warning', Heroicon::OutlinedChartBar),
            $this->kpi(__('admin.stats.high_card_count'), $this->combinationCount('high_card'), __('admin.stats.kpi_high_card_hint'), 'gray', Heroicon::OutlinedRectangleStack),
            $this->kpi(__('admin.stats.pair_count'), $this->combinationCount('pair'), __('admin.stats.kpi_pair_hint'), 'warning', Heroicon::OutlinedSquare2Stack),
            $this->kpi(__('admin.stats.two_pair_count'), $this->combinationCount('two_pair'), __('admin.stats.kpi_two_pair_hint'), 'warning', Heroicon::OutlinedSquares2x2),
            $this->kpi(__('admin.stats.three_of_a_kind_count'), $this->combinationCount('three_of_a_kind'), __('admin.stats.kpi_three_of_a_kind_hint'), 'info', Heroicon::OutlinedCircleStack),
            $this->kpi(__('admin.stats.straight_count'), $this->combinationCount('straight'), __('admin.stats.kpi_straight_hint'), 'info', Heroicon::OutlinedArrowTrendingUp),
            $this->kpi(__('admin.stats.full_house_count'), $this->combinationCount('full_house'), __('admin.stats.kpi_full_house_hint'), 'info', Heroicon::OutlinedHome),
            $this->kpi(__('admin.stats.four_of_a_kind_count'), $this->combinationCount('four_of_a_kind'), __('admin.stats.kpi_four_of_a_kind_hint'), 'danger', Heroicon::OutlinedBolt),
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

    public function rollsByModeChart(): array
    {
        return $this->doughnutChart($this->rollsByMode()->map(fn (array $row): array => [
            'label' => $row['mode'],
            'value' => $row['total'],
        ]));
    }

    public function rollsByDiceTypeChart(): array
    {
        return $this->doughnutChart($this->rollsByDiceType()->map(fn (array $row): array => [
            'label' => $row['dice_type'],
            'value' => $row['total'],
        ]));
    }

    public function rollsByDiceCountChart(): array
    {
        return $this->barChart(
            __('admin.stats.rolls_by_dice_count'),
            $this->rollsByDiceCount()->map(fn (array $row): array => [
                'label' => (string) $row['dice_count'],
                'value' => $row['total'],
            ]),
            '#f59e0b',
        );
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

    public function topSessionsChart(): array
    {
        return $this->barChart(
            __('admin.stats.top_dice_table_sessions'),
            $this->topSessions()->map(fn (array $row): array => [
                'label' => Str::limit($row['session_uuid'], 8, ''),
                'value' => $row['total_rolls'],
            ]),
            '#14b8a6',
        );
    }

    public function combinationDistributionChart(): array
    {
        return $this->doughnutChart($this->combinationCounts()->map(fn (array $row): array => [
            'label' => __("admin.combinations.{$row['combination_name']}"),
            'value' => $row['total'],
        ]));
    }

    public function combinationTrendChart(): array
    {
        $labels = $this->dailyCounts($this->pokerCombinationRollsQuery(), 'dice_rolls.rolled_at')->pluck('label');

        if ($labels->isEmpty()) {
            return $this->multiLineChart(collect(), []);
        }

        $combinations = $this->combinationCounts()
            ->filter(fn (array $row): bool => $row['total'] > 0)
            ->pluck('combination_name');

        $datasets = $combinations->map(function (string $combination) use ($labels): array {
            $rows = $this->dailyCounts(
                $this->pokerCombinationRollsQuery()->where('combination_name', $combination),
                'dice_rolls.rolled_at',
            )->keyBy('label');

            return [
                'label' => __("admin.combinations.{$combination}"),
                'data' => $labels->map(fn (string $label): int => (int) data_get($rows->get($label), 'value', 0))->values()->all(),
            ];
        })->values()->all();

        return $this->multiLineChart($labels, $datasets);
    }

    public function rollsByMode(): Collection
    {
        $resolvedRolls = $this->diceTableRollsQuery()
            ->selectRaw($this->resolvedModeSql() . ' as resolved_mode_code');

        return DB::query()
            ->fromSub($resolvedRolls, 'resolved_rolls')
            ->select('resolved_mode_code')
            ->selectRaw('COUNT(*) as total')
            ->whereNotNull('resolved_mode_code')
            ->groupBy('resolved_mode_code')
            ->orderByDesc('total')
            ->limit(12)
            ->get()
            ->map(fn (object $roll): array => [
                'mode_code' => $roll->resolved_mode_code,
                'mode' => $this->gameModeLabel($roll->resolved_mode_code),
                'total' => (int) $roll->total,
            ]);
    }

    public function rollsByDiceType(): Collection
    {
        return $this->diceTableRollsQuery()
            ->select('dice_type', DB::raw('COUNT(*) as total'))
            ->groupBy('dice_type')
            ->orderByDesc('total')
            ->limit(12)
            ->get()
            ->map(fn (DiceRoll $roll): array => [
                'dice_type' => $this->diceTypeLabel($roll->dice_type),
                'total' => (int) $roll->total,
            ]);
    }

    public function rollsByDiceCount(): Collection
    {
        return $this->diceTableRollsQuery()
            ->select('dice_count', DB::raw('COUNT(*) as total'))
            ->groupBy('dice_count')
            ->orderBy('dice_count')
            ->limit(20)
            ->get()
            ->map(fn (DiceRoll $roll): array => [
                'dice_count' => $roll->dice_count ?? __('admin.common.empty'),
                'total' => (int) $roll->total,
            ]);
    }

    public function combinationCounts(): Collection
    {
        $total = $this->pokerCombinationRollsQuery()->count();

        if ($total === 0) {
            return collect();
        }

        $counts = $this->pokerCombinationRollsQuery()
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
            ->with(['session:id,uuid', 'user:id,email', 'user.playerProfile:id,user_id,display_name'])
            ->latest('rolled_at')
            ->limit(15)
            ->get();
    }

    public function topUsers(): Collection
    {
        $rows = $this->diceTableRollsQuery()
            ->select('user_id', DB::raw('COUNT(*) as total_rolls'), DB::raw('MAX(rolled_at) as latest_roll'))
            ->groupBy('user_id')
            ->orderByDesc('total_rolls')
            ->limit(10)
            ->get();

        $users = User::query()
            ->with('playerProfile:id,user_id,display_name')
            ->whereIn('id', $rows->pluck('user_id')->filter()->all())
            ->get()
            ->keyBy('id');

        return $rows->map(fn (DiceRoll $row): array => [
            'user' => $this->displayUser($users->get($row->user_id), $row->user_id),
            'total_rolls' => (int) $row->total_rolls,
            'latest_roll' => $row->latest_roll,
        ]);
    }

    public function topSessions(): Collection
    {
        $rows = $this->diceTableRollsQuery()
            ->whereNotNull('game_session_id')
            ->select('game_session_id', DB::raw('COUNT(*) as total_rolls'), DB::raw('MAX(rolled_at) as latest_roll'))
            ->groupBy('game_session_id')
            ->orderByDesc('total_rolls')
            ->limit(10)
            ->get();

        $sessions = GameSession::query()
            ->withCount('participants')
            ->whereIn('id', $rows->pluck('game_session_id')->filter()->all())
            ->get()
            ->keyBy('id');

        return $rows->map(function (DiceRoll $row) use ($sessions): array {
            $session = $sessions->get($row->game_session_id);

            return [
                'session_uuid' => $session?->uuid ?? __('admin.common.empty'),
                'participants' => (int) ($session?->participants_count ?? 0),
                'total_rolls' => (int) $row->total_rolls,
                'latest_roll' => $row->latest_roll,
            ];
        });
    }

    public function modeSpecificRows(): Collection
    {
        return match ($this->selectedGameModeCode) {
            'dice_score' => $this->diceScoreRows(),
            'farkle' => $this->farkleRows(),
            'liar_dice' => $this->liarDiceRows(),
            'pig' => $this->pigRows(),
            'free_roll' => $this->freeRollRows(),
            default => collect(),
        };
    }

    public function modeSpecificTitle(): string
    {
        return __('admin.stats.mode_specific_stats', ['mode' => $this->gameModeLabel($this->selectedGameModeCode)]);
    }

    public function modeSpecificDescription(): string
    {
        return match ($this->selectedGameModeCode) {
            'dice_score' => __('admin.stats.dice_score_specific_hint'),
            'farkle' => __('admin.stats.farkle_specific_hint'),
            'liar_dice' => __('admin.stats.liar_dice_specific_hint'),
            'pig' => __('admin.stats.pig_specific_hint'),
            'free_roll' => __('admin.stats.free_roll_specific_hint'),
            default => __('admin.stats.mode_specific_empty_hint'),
        };
    }

    public function rollModeLabel(DiceRoll $roll): string
    {
        return $this->gameModeLabel($this->resolveRollModeCode($roll));
    }

    public function rollDiceIdentity(DiceRoll $roll): string
    {
        $parts = [$this->diceTypeLabel($roll->dice_type)];

        if (filled($roll->dice_profile_code)) {
            $parts[] = $roll->dice_profile_code;
        }

        return implode(' / ', array_filter($parts));
    }

    public function rollContextLabel(?string $code): string
    {
        return $this->translatedCode('roll_contexts', $code);
    }

    public function booleanLabel(bool $value): string
    {
        return $value ? __('admin.common.yes') : __('admin.common.no');
    }

    private function diceTableRollsQuery(): Builder
    {
        $query = $this->diceTableRollsBaseQuery();

        $this->applyRollFilters($query);

        return $this->applyPeriod($query, 'dice_rolls.rolled_at');
    }

    private function diceTableRollsBaseQuery(): Builder
    {
        return $this->applyDemoFilter($this->applyDiceTableScope(DiceRoll::query()));
    }

    private function pokerRollsQuery(): Builder
    {
        $query = $this->diceTableRollsQuery();

        return $query->whereRaw($this->resolvedModeSql() . ' = ?', ['dice_poker']);
    }

    private function pokerCombinationRollsQuery(): Builder
    {
        return $this->pokerRollsQuery()->whereNotNull('combination_name');
    }

    private function applyDiceTableScope(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            if ($this->diceRollsHaveGameId()) {
                $query->whereHas('game', fn (Builder $gameQuery) => $gameQuery->where('code', 'dice-table'));
            }

            $query->orWhereHas('session.game', fn (Builder $gameQuery) => $gameQuery->where('code', 'dice-table'));
        });
    }

    private function applyRollFilters(Builder $query): void
    {
        $query
            ->when($this->selectedGameModeCode, fn (Builder $query) => $query->whereRaw($this->resolvedModeSql() . ' = ?', [$this->selectedGameModeCode]))
            ->when($this->selectedDiceType, fn (Builder $query) => $query->where('dice_type', $this->selectedDiceType))
            ->when($this->selectedDiceProfileCode && $this->hasDiceRollColumn('dice_profile_code'), fn (Builder $query) => $query->where('dice_profile_code', $this->selectedDiceProfileCode))
            ->when($this->selectedRollContext && $this->hasDiceRollColumn('roll_context'), fn (Builder $query) => $query->where('roll_context', $this->selectedRollContext))
            ->when($this->selectedCombinationName && $this->showPokerStats(), fn (Builder $query) => $query->where('combination_name', $this->selectedCombinationName))
            ->when($this->selectedUserId, fn (Builder $query) => $query->where('user_id', $this->selectedUserId))
            ->when($this->selectedSessionUuid, fn (Builder $query) => $query->whereHas('session', fn (Builder $sessionQuery) => $sessionQuery->where('uuid', $this->selectedSessionUuid)));

        if ($this->selectedFreeRollState === 'free') {
            $this->applyFreeRollScope($query, true);
        } elseif ($this->selectedFreeRollState === 'game') {
            $this->applyFreeRollScope($query, false);
        }
    }

    private function applyFreeRollScope(Builder $query, bool $free): void
    {
        if ($this->hasDiceRollColumn('is_free_roll')) {
            $query->where('is_free_roll', $free);

            return;
        }

        $free
            ? $query->whereNull('game_session_id')
            : $query->whereNotNull('game_session_id');
    }

    private function columnOptions(string $column, ?callable $label = null): array
    {
        return $this->diceTableRollsBaseQuery()
            ->whereNotNull($column)
            ->orderBy($column)
            ->pluck($column, $column)
            ->mapWithKeys(fn (?string $value, string $key): array => [
                $key => $label ? $label($value) : (string) $value,
            ])
            ->all();
    }

    private function mostUsedGameMode(): string
    {
        $resolvedRolls = $this->diceTableRollsQuery()
            ->selectRaw($this->resolvedModeSql() . ' as resolved_mode_code');

        $code = DB::query()
            ->fromSub($resolvedRolls, 'resolved_rolls')
            ->select('resolved_mode_code')
            ->selectRaw('COUNT(*) as total')
            ->whereNotNull('resolved_mode_code')
            ->groupBy('resolved_mode_code')
            ->orderByDesc('total')
            ->value('resolved_mode_code');

        return $this->gameModeLabel($code);
    }

    private function mostUsedDiceType(): string
    {
        $type = $this->diceTableRollsQuery()
            ->select('dice_type', DB::raw('COUNT(*) as total'))
            ->whereNotNull('dice_type')
            ->groupBy('dice_type')
            ->orderByDesc('total')
            ->value('dice_type');

        return $this->diceTypeLabel($type);
    }

    private function freeRollPercentage(): string
    {
        $base = $this->diceTableRollsQuery();
        $total = (clone $base)->count();

        if ($total === 0) {
            return $this->percent(0, 0);
        }

        $free = clone $base;
        $this->applyFreeRollScope($free, true);

        return $this->percent($free->count(), $total);
    }

    private function mostCommonCombination(): string
    {
        $combination = $this->pokerCombinationRollsQuery()
            ->select('combination_name', DB::raw('COUNT(*) as total'))
            ->groupBy('combination_name')
            ->orderByDesc('total')
            ->value('combination_name');

        return $combination ? __("admin.combinations.{$combination}") : __('admin.common.empty');
    }

    private function rarestCombination(): string
    {
        $row = $this->combinationCounts()
            ->filter(fn (array $row): bool => $row['total'] > 0)
            ->sortBy('total')
            ->first();

        return $row ? __("admin.combinations.{$row['combination_name']}") : __('admin.common.empty');
    }

    private function combinationCount(string $combination): int
    {
        return $this->pokerCombinationRollsQuery()
            ->where('combination_name', $combination)
            ->count();
    }

    private function diceScoreRows(): Collection
    {
        $rolls = $this->metadataRolls();
        $categoryRows = $this->metadataCategoryStats($rolls);

        return collect([
            $this->summaryRow(__('admin.stats.categories_used'), $categoryRows->pluck('label')->implode(', '), __('admin.stats.categories_used_hint')),
            $this->summaryRow(__('admin.stats.best_score'), $this->metadataMax($rolls, ['score', 'points', 'category_score']), __('admin.stats.best_score_hint')),
            $this->summaryRow(__('admin.stats.failed_categories'), $this->metadataBooleanCount($rolls, ['failed', 'is_failed', 'zero_score']), __('admin.stats.failed_categories_hint')),
        ])->merge($categoryRows->take(6));
    }

    private function farkleRows(): Collection
    {
        $rolls = $this->metadataRolls();

        return collect([
            $this->summaryRow(__('admin.stats.farkles'), $this->metadataBooleanCount($rolls, ['farkle', 'is_farkle']), __('admin.stats.farkles_hint')),
            $this->summaryRow(__('admin.stats.average_turn_points'), $this->metadataAverage($rolls, ['turn_points', 'turn_score', 'points']), __('admin.stats.average_turn_points_hint')),
            $this->summaryRow(__('admin.stats.risk_rolls'), $this->rollContextCount('risk_roll'), __('admin.stats.risk_rolls_hint')),
            $this->summaryRow(__('admin.stats.banked_points'), $this->metadataSum($rolls, ['banked_points', 'banked', 'points_banked']), __('admin.stats.banked_points_hint')),
            $this->summaryRow(__('admin.stats.best_turn'), $this->metadataMax($rolls, ['turn_points', 'turn_score', 'points']), __('admin.stats.best_turn_hint')),
        ]);
    }

    private function liarDiceRows(): Collection
    {
        $rolls = $this->metadataRolls();

        return collect([
            $this->summaryRow(__('admin.stats.challenges_launched'), $this->metadataBooleanCount($rolls, ['challenge', 'challenge_launched']), __('admin.stats.challenges_launched_hint')),
            $this->summaryRow(__('admin.stats.successful_challenges'), $this->metadataBooleanCount($rolls, ['challenge_success', 'challenge_won']), __('admin.stats.successful_challenges_hint')),
            $this->summaryRow(__('admin.stats.failed_challenges'), $this->metadataBooleanCount($rolls, ['challenge_failed', 'challenge_lost']), __('admin.stats.failed_challenges_hint')),
            $this->summaryRow(__('admin.stats.dice_lost'), $this->metadataSum($rolls, ['dice_lost', 'lost_dice']), __('admin.stats.dice_lost_hint')),
            $this->summaryRow(__('admin.stats.average_bid'), $this->metadataAverage($rolls, ['bid_quantity', 'bid.amount', 'bid_quantity_average']), __('admin.stats.average_bid_hint')),
        ]);
    }

    private function pigRows(): Collection
    {
        $rolls = $this->metadataRolls();

        return collect([
            $this->summaryRow(__('admin.stats.rolls_with_one'), $this->rollsContainingFace($rolls, 1), __('admin.stats.rolls_with_one_hint')),
            $this->summaryRow(__('admin.stats.points_lost'), $this->metadataSum($rolls, ['points_lost', 'lost_points']), __('admin.stats.points_lost_hint')),
            $this->summaryRow(__('admin.stats.banked_points'), $this->metadataSum($rolls, ['banked_points', 'banked', 'points_banked']), __('admin.stats.banked_points_hint')),
            $this->summaryRow(__('admin.stats.average_turn_points'), $this->metadataAverage($rolls, ['turn_points', 'turn_score', 'points']), __('admin.stats.average_turn_points_hint')),
        ]);
    }

    private function freeRollRows(): Collection
    {
        $rolls = $this->diceTableRollsQuery()->get(['dice_type', 'dice_count', 'dice_sides', 'result']);
        $standardRolls = $rolls->filter(fn (DiceRoll $roll): bool => ($roll->dice_type ?? 'standard') === 'standard');

        return collect([
            $this->summaryRow(__('admin.stats.free_rolls_by_dice_type'), $this->topValue($rolls->pluck('dice_type')), __('admin.stats.free_rolls_by_dice_type_hint')),
            $this->summaryRow(__('admin.stats.free_rolls_by_dice_count'), $this->topValue($rolls->pluck('dice_count')->map(fn ($value) => (string) $value)), __('admin.stats.free_rolls_by_dice_count_hint')),
            $this->summaryRow(__('admin.stats.frequent_results'), $this->topValue($standardRolls->flatMap(fn (DiceRoll $roll): array => $roll->result ?? [])), __('admin.stats.frequent_results_hint')),
            $this->summaryRow(__('admin.stats.face_distribution'), $this->faceDistribution($standardRolls), __('admin.stats.face_distribution_hint')),
        ]);
    }

    private function metadataRolls(): Collection
    {
        return $this->diceTableRollsQuery()->get(['metadata', 'result', 'roll_context']);
    }

    private function metadataCategoryStats(Collection $rolls): Collection
    {
        $rows = $rolls
            ->map(function (DiceRoll $roll): ?array {
                $category = $this->metadataFirst($roll->metadata, ['category_code', 'category', 'score.category_code']);
                $score = $this->metadataFirstNumeric($roll->metadata, ['score', 'points', 'category_score']);

                if (blank($category)) {
                    return null;
                }

                return [
                    'category' => (string) $category,
                    'score' => $score,
                ];
            })
            ->filter()
            ->groupBy('category');

        return $rows->map(function (Collection $items, string $category): array {
            $scores = $items->pluck('score')->filter(fn ($value): bool => is_numeric($value));

            return $this->summaryRow(
                $this->translatedCode('dice_score_categories', $category),
                $items->count(),
                $scores->isNotEmpty()
                    ? __('admin.stats.average_score_value', ['score' => number_format($scores->avg(), 1)])
                    : __('admin.stats.average_score_unavailable'),
            );
        })->values();
    }

    private function rollContextCount(string $context): int
    {
        if (! $this->hasDiceRollColumn('roll_context')) {
            return 0;
        }

        return $this->diceTableRollsQuery()->where('roll_context', $context)->count();
    }

    private function metadataBooleanCount(Collection $rolls, array $paths): int
    {
        return $rolls
            ->filter(fn (DiceRoll $roll): bool => (bool) $this->metadataFirst($roll->metadata, $paths))
            ->count();
    }

    private function metadataSum(Collection $rolls, array $paths): string
    {
        $values = $rolls
            ->map(fn (DiceRoll $roll): mixed => $this->metadataFirstNumeric($roll->metadata, $paths))
            ->filter(fn ($value): bool => is_numeric($value));

        return $values->isNotEmpty() ? (string) $values->sum() : __('admin.common.not_enough_data');
    }

    private function metadataMax(Collection $rolls, array $paths): string
    {
        $values = $rolls
            ->map(fn (DiceRoll $roll): mixed => $this->metadataFirstNumeric($roll->metadata, $paths))
            ->filter(fn ($value): bool => is_numeric($value));

        return $values->isNotEmpty() ? (string) $values->max() : __('admin.common.not_enough_data');
    }

    private function metadataAverage(Collection $rolls, array $paths): string
    {
        $values = $rolls
            ->map(fn (DiceRoll $roll): mixed => $this->metadataFirstNumeric($roll->metadata, $paths))
            ->filter(fn ($value): bool => is_numeric($value));

        return $values->isNotEmpty() ? number_format($values->avg(), 1) : __('admin.common.not_enough_data');
    }

    private function metadataFirst(?array $metadata, array $paths): mixed
    {
        foreach ($paths as $path) {
            foreach ([$path, "client_metadata.{$path}", "game.{$path}"] as $candidate) {
                $value = data_get($metadata, $candidate);

                if (filled($value)) {
                    return $value;
                }
            }
        }

        return null;
    }

    private function metadataFirstNumeric(?array $metadata, array $paths): mixed
    {
        $value = $this->metadataFirst($metadata, $paths);

        return is_numeric($value) ? $value : null;
    }

    private function rollsContainingFace(Collection $rolls, int $face): int
    {
        return $rolls
            ->filter(fn (DiceRoll $roll): bool => collect($roll->result ?? [])->contains($face))
            ->count();
    }

    private function topValue(Collection $values): string
    {
        $value = $values
            ->filter(fn ($value): bool => filled($value))
            ->countBy(fn ($value): string => (string) $value)
            ->sortDesc()
            ->keys()
            ->first();

        return filled($value) ? (string) $value : __('admin.common.not_enough_data');
    }

    private function faceDistribution(Collection $rolls): string
    {
        $counts = $rolls
            ->flatMap(fn (DiceRoll $roll): array => $roll->result ?? [])
            ->filter(fn ($value): bool => is_numeric($value))
            ->countBy(fn ($value): string => (string) $value)
            ->sortKeys();

        if ($counts->isEmpty()) {
            return __('admin.common.not_enough_data');
        }

        return $counts
            ->map(fn (int $total, string $face): string => "{$face}: {$total}")
            ->implode(' / ');
    }

    private function summaryRow(string $label, mixed $value, string $description): array
    {
        return [
            'label' => $label,
            'value' => blank($value) ? __('admin.common.not_enough_data') : (string) $value,
            'description' => $description,
        ];
    }

    private function displayUser(?User $user, mixed $userId = null): string
    {
        if ($user?->playerProfile?->display_name) {
            return $user->playerProfile->display_name;
        }

        if ($user?->email) {
            return $user->email;
        }

        return $userId ? __('admin.common.legacy_unknown') : __('admin.common.guest');
    }

    private function resolveRollModeCode(DiceRoll $roll): ?string
    {
        if (filled($roll->game_mode_code)) {
            return $roll->game_mode_code;
        }

        if ($roll->dice_type === 'poker' && filled($roll->combination_name)) {
            return 'dice_poker';
        }

        if ($roll->is_free_roll || blank($roll->game_session_id)) {
            return 'free_roll';
        }

        return null;
    }

    private function gameModeLabel(?string $code): string
    {
        return $this->translatedCode('dice_game_modes', $code);
    }

    private function diceTypeLabel(?string $code): string
    {
        return $this->translatedCode('dice_types', $code);
    }

    private function translatedCode(string $group, ?string $code): string
    {
        if (blank($code)) {
            return __('admin.common.legacy_unknown');
        }

        $key = "admin.{$group}.{$code}";
        $translated = __($key);

        return $translated === $key ? Str::headline((string) $code) : $translated;
    }

    private function resolvedModeSql(string $table = 'dice_rolls'): string
    {
        $gameModeColumn = $this->hasDiceRollColumn('game_mode_code') ? "{$table}.game_mode_code" : 'NULL';

        return "COALESCE({$gameModeColumn}, CASE WHEN {$table}.dice_type = 'poker' AND {$table}.combination_name IS NOT NULL THEN 'dice_poker' WHEN {$table}.game_session_id IS NULL THEN 'free_roll' ELSE NULL END)";
    }

    private function hasDiceRollColumn(string $column): bool
    {
        static $cache = [];

        return $cache[$column] ??= Schema::hasColumn('dice_rolls', $column);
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
