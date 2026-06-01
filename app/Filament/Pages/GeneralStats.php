<?php

namespace App\Filament\Pages;

use App\Models\DiceRoll;
use App\Models\Game;
use App\Models\GameMode;
use App\Models\GameSession;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GeneralStats extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 80;

    protected string $view = 'filament.pages.general-stats';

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

    public function sessionsByGame(): Collection
    {
        return Game::query()
            ->withCount('sessions')
            ->orderByDesc('sessions_count')
            ->limit(10)
            ->get(['id', 'code', 'name']);
    }

    public function sessionsByMode(): Collection
    {
        return GameMode::query()
            ->with('game:id,name')
            ->withCount('sessions')
            ->orderByDesc('sessions_count')
            ->limit(10)
            ->get(['id', 'game_id', 'code', 'name']);
    }

    public function diceRollsByDay(): Collection
    {
        return DiceRoll::query()
            ->selectRaw('DATE(rolled_at) as day, COUNT(*) as total')
            ->where('rolled_at', '>=', now()->subDays(14)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->get();
    }

    public function newUsersByDay(): Collection
    {
        return DB::table('users')
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->where('created_at', '>=', now()->subDays(14)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->get();
    }

    public function activeUsersByDay(): Collection
    {
        return DB::table('users')
            ->selectRaw('DATE(last_seen_at) as day, COUNT(*) as total')
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', now()->subDays(14)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->get();
    }

    public function resultDistribution(): array
    {
        return [
            __('admin.stats.finished_with_winner') => GameSession::query()
                ->where('status', GameSession::STATUS_FINISHED)
                ->whereNotNull('winner_user_id')
                ->count(),
            __('admin.stats.finished_without_winner') => GameSession::query()
                ->where('status', GameSession::STATUS_FINISHED)
                ->whereNull('winner_user_id')
                ->count(),
            __('admin.status.sessions.cancelled') => GameSession::query()
                ->where('status', GameSession::STATUS_CANCELLED)
                ->count(),
        ];
    }

    public function resultDistributionRows(): Collection
    {
        return collect($this->resultDistribution())
            ->map(fn (int $total, string $name): array => [
                'name' => $name,
                'total' => $total,
            ])
            ->values();
    }

    public function sessionsByModeRows(): Collection
    {
        return $this->sessionsByMode()
            ->map(fn (GameMode $mode): array => [
                'name' => trim(($mode->game?->name ?? __('admin.common.empty')) . ' / ' . $mode->name),
                'total' => $mode->sessions_count,
            ])
            ->values();
    }

    public function averageSessionDuration(): ?int
    {
        $durations = GameSession::query()
            ->whereNotNull('started_at')
            ->whereNotNull('finished_at')
            ->get(['started_at', 'finished_at'])
            ->map(fn (GameSession $session): int => $session->started_at->diffInSeconds($session->finished_at));

        return $durations->isEmpty() ? null : (int) round($durations->avg());
    }

    public function formatSeconds(?int $seconds): string
    {
        if ($seconds === null) {
            return __('admin.common.not_enough_data');
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remainingSeconds = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $remainingSeconds);
    }
}
