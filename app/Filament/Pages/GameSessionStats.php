<?php

namespace App\Filament\Pages;

use App\Models\GameMode;
use App\Models\GameSession;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GameSessionStats extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?int $navigationSort = 85;

    protected string $view = 'filament.pages.game-session-stats';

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

    public function sessionsByStatus(): Collection
    {
        return GameSession::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->get()
            ->map(fn (GameSession $session): array => [
                'status' => __("admin.status.sessions.{$session->status}"),
                'total' => (int) $session->total,
            ]);
    }

    public function sessionsByGame(): Collection
    {
        return DB::table('game_sessions')
            ->join('games', 'games.id', '=', 'game_sessions.game_id')
            ->selectRaw('games.name as name, COUNT(*) as total')
            ->groupBy('games.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();
    }

    public function sessionsByMode(): Collection
    {
        return GameMode::query()
            ->with('game:id,name')
            ->withCount('sessions')
            ->orderByDesc('sessions_count')
            ->limit(10)
            ->get()
            ->map(fn (GameMode $mode): array => [
                'name' => ($mode->game?->name ?? __('admin.common.empty')) . ' / ' . $mode->name,
                'total' => $mode->sessions_count,
            ]);
    }

    public function sessionsCreatedToday(): int
    {
        return GameSession::query()->whereDate('created_at', today())->count();
    }

    public function sessionsFinishedToday(): int
    {
        return GameSession::query()->whereDate('finished_at', today())->count();
    }

    public function averageSessionDuration(): string
    {
        $durations = GameSession::query()
            ->whereNotNull('started_at')
            ->whereNotNull('finished_at')
            ->get(['started_at', 'finished_at'])
            ->map(fn (GameSession $session): int => $session->started_at->diffInSeconds($session->finished_at));

        if ($durations->isEmpty()) {
            return __('admin.common.not_enough_data');
        }

        $seconds = (int) round($durations->avg());

        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    public function latestActiveSessions(): Collection
    {
        return GameSession::query()
            ->with(['game', 'mode'])
            ->where('status', GameSession::STATUS_ACTIVE)
            ->latest('last_activity_at')
            ->limit(10)
            ->get();
    }

    public function latestFinishedSessions(): Collection
    {
        return GameSession::query()
            ->with(['game', 'mode'])
            ->where('status', GameSession::STATUS_FINISHED)
            ->latest('finished_at')
            ->limit(10)
            ->get();
    }
}
