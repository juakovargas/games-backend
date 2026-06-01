<?php

namespace App\Filament\Widgets;

use App\Models\DiceRoll;
use App\Models\Game;
use App\Models\GameSession;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class AdminStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make(__('admin.widgets.total_users'), User::query()->count()),
            Stat::make(__('admin.widgets.users_online'), User::query()
                ->where('last_seen_at', '>=', now()->subMinutes(5))
                ->count()),
            Stat::make(__('admin.widgets.new_users_today'), User::query()
                ->whereDate('created_at', today())
                ->count()),
            Stat::make(__('admin.widgets.new_users_this_week'), User::query()
                ->where('created_at', '>=', now()->startOfWeek())
                ->count()),
            Stat::make(__('admin.widgets.total_games'), Game::query()->count()),
            Stat::make(__('admin.widgets.active_games'), Game::query()
                ->where('is_active', true)
                ->count()),
            Stat::make(__('admin.widgets.active_sessions'), GameSession::query()
                ->where('status', GameSession::STATUS_ACTIVE)
                ->count()),
            Stat::make(__('admin.widgets.waiting_sessions'), GameSession::query()
                ->where('status', GameSession::STATUS_WAITING)
                ->count()),
            Stat::make(__('admin.widgets.finished_sessions'), GameSession::query()
                ->where('status', GameSession::STATUS_FINISHED)
                ->count()),
            Stat::make(__('admin.widgets.total_dice_rolls'), DiceRoll::query()->count()),
            Stat::make(__('admin.widgets.dice_rolls_today'), DiceRoll::query()
                ->whereDate('rolled_at', today())
                ->count()),
            Stat::make(__('admin.widgets.dice_rolls_this_week'), DiceRoll::query()
                ->where('rolled_at', '>=', now()->startOfWeek())
                ->count()),
            Stat::make(__('admin.widgets.average_rolls_per_session'), $this->averageRollsPerSession()),
            Stat::make(__('admin.widgets.most_active_game'), $this->mostActiveGame()),
            Stat::make(__('admin.widgets.most_used_dice_type'), $this->mostUsedDiceType()),
        ];
    }

    private function averageRollsPerSession(): string
    {
        $counts = DiceRoll::query()
            ->select('game_session_id', DB::raw('COUNT(*) as total'))
            ->groupBy('game_session_id')
            ->pluck('total');

        return $counts->isEmpty() ? __('admin.common.not_enough_data') : number_format((float) $counts->avg(), 2);
    }

    private function mostActiveGame(): string
    {
        return Game::query()
            ->withCount('sessions')
            ->orderByDesc('sessions_count')
            ->value('name') ?? __('admin.common.not_enough_data');
    }

    private function mostUsedDiceType(): string
    {
        return DiceRoll::query()
            ->select('dice_type', DB::raw('COUNT(*) as total'))
            ->groupBy('dice_type')
            ->orderByDesc('total')
            ->value('dice_type') ?? __('admin.common.not_enough_data');
    }
}
