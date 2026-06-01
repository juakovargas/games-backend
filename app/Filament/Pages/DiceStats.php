<?php

namespace App\Filament\Pages;

use App\Models\DiceRoll;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DiceStats extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?int $navigationSort = 88;

    protected string $view = 'filament.pages.dice-stats';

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

    public function rollsByDiceType(): Collection
    {
        return $this->groupCount('dice_type');
    }

    public function rollsBySides(): Collection
    {
        return $this->groupCount('dice_sides');
    }

    public function rollsByDiceCount(): Collection
    {
        return $this->groupCount('dice_count');
    }

    public function rollsByDay(): Collection
    {
        return DiceRoll::query()
            ->selectRaw('DATE(rolled_at) as item, COUNT(*) as total')
            ->where('rolled_at', '>=', now()->subDays(14)->startOfDay())
            ->groupBy('item')
            ->orderBy('item')
            ->get();
    }

    public function commonNumericResultTotals(): Collection
    {
        return DiceRoll::query()
            ->get(['result'])
            ->map(fn (DiceRoll $roll): int => array_sum(array_filter($roll->result ?? [], 'is_numeric')))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->map(fn (int $total, int $sum): array => [
                'item' => (string) $sum,
                'total' => $total,
            ])
            ->values()
            ->take(10);
    }

    public function topUsersByRolls(): Collection
    {
        return DB::table('dice_rolls')
            ->leftJoin('users', 'users.id', '=', 'dice_rolls.user_id')
            ->leftJoin('player_profiles', 'player_profiles.user_id', '=', 'users.id')
            ->selectRaw('COALESCE(player_profiles.display_name, users.name, ?) as item, COUNT(*) as total', [__('admin.common.guest')])
            ->groupBy('item')
            ->orderByDesc('total')
            ->limit(10)
            ->get();
    }

    public function latestRolls(): Collection
    {
        return DiceRoll::query()
            ->with(['session', 'user.playerProfile'])
            ->latest('rolled_at')
            ->limit(10)
            ->get();
    }

    private function groupCount(string $column): Collection
    {
        return DiceRoll::query()
            ->select($column . ' as item', DB::raw('COUNT(*) as total'))
            ->groupBy($column)
            ->orderByDesc('total')
            ->get();
    }
}
