<?php

namespace App\Filament\Pages;

use App\Models\DiceRoll;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DiceTableStats extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCubeTransparent;

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.dice-table-stats';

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

    public function totalRolls(): int
    {
        return $this->diceTableRolls()->count();
    }

    public function pokerRollsToday(): int
    {
        return $this->diceTableRolls()->whereDate('rolled_at', today())->count();
    }

    public function rollsByUser(): Collection
    {
        $guestLabel = __('admin.common.guest');

        return DB::table('dice_rolls')
            ->join('game_sessions', 'game_sessions.id', '=', 'dice_rolls.game_session_id')
            ->join('games', 'games.id', '=', 'game_sessions.game_id')
            ->leftJoin('users', 'users.id', '=', 'dice_rolls.user_id')
            ->leftJoin('player_profiles', 'player_profiles.user_id', '=', 'users.id')
            ->where('games.code', 'dice-table')
            ->selectRaw('COALESCE(player_profiles.display_name, users.name, ?) as name, COUNT(*) as total', [$guestLabel])
            ->groupBy('name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();
    }

    public function rollsBySession(): Collection
    {
        return DB::table('dice_rolls')
            ->join('game_sessions', 'game_sessions.id', '=', 'dice_rolls.game_session_id')
            ->join('games', 'games.id', '=', 'game_sessions.game_id')
            ->where('games.code', 'dice-table')
            ->selectRaw('game_sessions.uuid as uuid, COUNT(*) as total')
            ->groupBy('game_sessions.uuid')
            ->orderByDesc('total')
            ->limit(10)
            ->get();
    }

    public function frequentResults(): Collection
    {
        return $this->diceTableRolls()
            ->select('normalized_result', DB::raw('COUNT(*) as total'))
            ->groupBy('normalized_result')
            ->orderByDesc('total')
            ->limit(10)
            ->get();
    }

    public function combinationCounts(): Collection
    {
        $counts = $this->diceTableRolls()
            ->select('combination_name', DB::raw('COUNT(*) as total'))
            ->groupBy('combination_name')
            ->orderByDesc('total')
            ->pluck('total', 'combination_name');

        return collect([
            'five_of_a_kind',
            'four_of_a_kind',
            'full_house',
            'three_of_a_kind',
            'two_pair',
            'pair',
            'straight',
            'high_card',
        ])->map(fn (string $combination): array => [
            'combination_name' => $combination,
            'total' => (int) ($counts[$combination] ?? 0),
        ]);
    }

    public function averageRollsPerSession(): string
    {
        $counts = $this->diceTableRolls()
            ->select('game_session_id', DB::raw('COUNT(*) as total'))
            ->groupBy('game_session_id')
            ->pluck('total');

        return $counts->isEmpty() ? __('admin.common.not_enough_data') : number_format((float) $counts->avg(), 2);
    }

    public function latestRolls(): Collection
    {
        return $this->diceTableRolls()
            ->with(['session', 'user.playerProfile'])
            ->latest('rolled_at')
            ->limit(10)
            ->get();
    }

    private function diceTableRolls()
    {
        return DiceRoll::query()
            ->where('dice_type', 'poker')
            ->whereHas('session.game', fn ($query) => $query->where('code', 'dice-table'));
    }
}
