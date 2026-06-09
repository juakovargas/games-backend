<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDiceTableMatchSummaryRequest;
use App\Models\DiceTableMatchPlayer;
use App\Models\DiceTableMatchSummary;
use App\Models\DiceTableUserStat;
use App\Models\Game;
use App\Models\GameMode;
use App\Models\GameSession;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DiceTableMatchSummaryController extends Controller
{
    use ApiResponse;

    private const HAND_RANKS = [
        'high_card' => 1,
        'pair' => 2,
        'two_pair' => 3,
        'three_of_a_kind' => 4,
        'straight' => 5,
        'full_house' => 6,
        'four_of_a_kind' => 7,
        'five_of_a_kind' => 8,
    ];

    public function store(StoreDiceTableMatchSummaryRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $game = Game::query()->where('code', $data['game_code'])->first();
        $gameMode = $this->resolveGameMode($game, $data['game_mode_code']);
        $session = $this->resolveSession($data['backend_session_uuid'] ?? null);
        $currentUserPlayerIndex = $this->resolveCurrentUserPlayerIndex($data['players']);

        $summary = DB::transaction(function () use ($data, $request, $user, $game, $gameMode, $session, $currentUserPlayerIndex): DiceTableMatchSummary {
            $bestHand = $data['best_hand'] ?? [];

            $summary = DiceTableMatchSummary::query()->create([
                'user_id' => $user->id,
                'game_id' => $game?->id,
                'game_mode_id' => $gameMode?->id,
                'game_session_id' => $session?->id,
                'backend_session_uuid' => $data['backend_session_uuid'] ?? null,
                'game_code' => $data['game_code'],
                'game_mode_code' => $data['game_mode_code'],
                'play_mode' => $data['play_mode'] ?? null,
                'ai_difficulty' => $data['ai_difficulty'] ?? null,
                'started_at' => $data['started_at'] ?? null,
                'finished_at' => $data['finished_at'] ?? null,
                'duration_seconds' => $data['duration_seconds'] ?? null,
                'player_count' => $data['player_count'] ?? count($data['players']),
                'winner_player_index' => $data['winner_player_index'] ?? null,
                'winner_display_name' => $data['winner_display_name'] ?? null,
                'best_hand_code' => $bestHand['hand_code'] ?? null,
                'best_hand_label' => $bestHand['hand_label'] ?? null,
                'best_hand_faces' => $bestHand['faces'] ?? null,
                'best_hand_rank' => $this->resolveHandRank($bestHand['hand_code'] ?? null, $bestHand['rank'] ?? null),
                'best_hand_player_index' => $bestHand['player_index'] ?? null,
                'best_hand_round' => $bestHand['round'] ?? null,
                'hand_counts' => $this->normalizeHandCounts($data['hand_counts'] ?? null),
                'roll_source_summary' => $data['roll_source_summary'] ?? null,
                'final_result_summary' => $data['final_result_summary'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'raw_payload' => $request->all(),
            ]);

            foreach ($data['players'] as $player) {
                $playerIndex = (int) $player['player_index'];
                $isAi = (bool) ($player['is_ai'] ?? false);

                $summary->players()->create([
                    'user_id' => (! $isAi && $currentUserPlayerIndex === $playerIndex) ? $user->id : null,
                    'player_index' => $playerIndex,
                    'display_name' => $player['display_name'] ?? null,
                    'auth_provider' => $player['auth_provider'] ?? null,
                    'is_ai' => $isAi,
                    'ai_difficulty' => $player['ai_difficulty'] ?? null,
                    'final_position' => $player['final_position'] ?? null,
                    'rounds_won' => $player['rounds_won'] ?? 0,
                    'total_rolls' => $player['total_rolls'] ?? 0,
                    'best_hand_code' => $player['best_hand_code'] ?? null,
                    'best_hand_label' => $player['best_hand_label'] ?? null,
                    'best_hand_faces' => $player['best_hand_faces'] ?? null,
                    'best_hand_rank' => $this->resolveHandRank($player['best_hand_code'] ?? null, $player['best_hand_rank'] ?? null),
                    'hand_counts' => array_key_exists('hand_counts', $player) ? $this->normalizeHandCounts($player['hand_counts']) : null,
                    'metadata' => $player['metadata'] ?? null,
                ]);
            }

            $this->updateUserStats($user, $summary, $data, $currentUserPlayerIndex);

            return $summary->load('players');
        });

        return $this->success([
            'id' => $summary->id,
            'uuid' => $summary->uuid,
            'game_code' => $summary->game_code,
            'game_mode_code' => $summary->game_mode_code,
            'created_at' => $summary->created_at?->toISOString(),
            'stats_updated' => true,
        ], 'Match summary saved.', 201);
    }

    public function myStats(Request $request): JsonResponse
    {
        $stat = DiceTableUserStat::query()
            ->where('user_id', $request->user()->id)
            ->first();

        return $this->success($this->formatUserStats($stat));
    }

    public function myMatches(Request $request): JsonResponse
    {
        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'game_mode_code' => ['nullable', 'string', 'max:80'],
            'play_mode' => ['nullable', 'string', 'max:80'],
        ]);

        $matches = DiceTableMatchSummary::query()
            ->where('user_id', $request->user()->id)
            ->with(['players' => fn ($query) => $query->orderBy('player_index')])
            ->when($data['game_mode_code'] ?? null, fn ($query, string $code) => $query->where('game_mode_code', $code))
            ->when($data['play_mode'] ?? null, fn ($query, string $playMode) => $query->where('play_mode', $playMode))
            ->latest('finished_at')
            ->latest('created_at')
            ->paginate($data['per_page'] ?? 15);

        return $this->success([
            'items' => collect($matches->items())
                ->map(fn (DiceTableMatchSummary $summary): array => $this->formatMatchSummary($summary))
                ->values(),
            'pagination' => [
                'current_page' => $matches->currentPage(),
                'per_page' => $matches->perPage(),
                'total' => $matches->total(),
                'last_page' => $matches->lastPage(),
            ],
        ]);
    }

    public function globalStats(): JsonResponse
    {
        $handCounts = $this->aggregateHandCounts(DiceTableMatchSummary::query());
        $latestMatch = DiceTableMatchSummary::query()
            ->orderByRaw('COALESCE(finished_at, created_at) DESC')
            ->first();

        return $this->success([
            'total_matches' => DiceTableMatchSummary::query()->count(),
            'total_dice_poker_matches' => DiceTableMatchSummary::query()->where('game_mode_code', 'dice_poker')->count(),
            'total_vs_ai_matches' => DiceTableMatchSummary::query()->where('play_mode', 'vs_ai')->count(),
            'total_players' => DiceTableMatchPlayer::query()->count(),
            'total_rolls_from_summaries' => (int) DiceTableMatchPlayer::query()->sum('total_rolls'),
            'global_best_hand' => $this->formatBestHand($this->bestSummaryHand()),
            'hand_counts' => $handCounts,
            'latest_match_at' => ($latestMatch?->finished_at ?? $latestMatch?->created_at)?->toISOString(),
        ]);
    }

    public function dicePokerHandStats(): JsonResponse
    {
        $query = DiceTableMatchSummary::query()->where('game_mode_code', 'dice_poker');
        $counts = $this->aggregateHandCounts($query);
        $totalHands = array_sum($counts);

        return $this->success([
            'total_hands' => $totalHands,
            'counts' => $counts,
            'percentages' => collect($counts)
                ->map(fn (int $count): float => $totalHands > 0 ? round(($count / $totalHands) * 100, 1) : 0.0)
                ->all(),
            'best_hand_seen' => $this->formatBestHand($this->bestSummaryHand('dice_poker')),
            'by_play_mode' => $this->handCountsByPlayMode(),
        ]);
    }

    public function rankings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['nullable', 'string', Rule::in(['wins', 'best_hand', 'games_played', 'four_of_a_kind', 'five_of_a_kind'])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $type = $data['type'] ?? 'wins';
        $limit = (int) ($data['limit'] ?? 50);
        $stats = DiceTableUserStat::query()
            ->with('user.playerProfile')
            ->get()
            ->sort($this->rankingSorter($type))
            ->values()
            ->take($limit);

        return $this->success([
            'type' => $type,
            'items' => $stats->map(fn (DiceTableUserStat $stat, int $index): array => [
                'rank' => $index + 1,
                'user_id' => $stat->user_id,
                'display_name' => $this->displayName($stat->user),
                'avatar_url' => $stat->user?->playerProfile?->avatar_url,
                'value' => $this->rankingValue($stat, $type),
                'extra' => $this->rankingExtra($stat, $type),
            ])->values(),
        ]);
    }

    private function resolveGameMode(?Game $game, string $gameModeCode): ?GameMode
    {
        if ($game) {
            return $game->modes()->where('code', $gameModeCode)->first();
        }

        return GameMode::query()->where('code', $gameModeCode)->first();
    }

    private function resolveSession(?string $uuid): ?GameSession
    {
        if (blank($uuid)) {
            return null;
        }

        return GameSession::query()->where('uuid', $uuid)->first();
    }

    private function updateUserStats(User $user, DiceTableMatchSummary $summary, array $data, ?int $currentUserPlayerIndex): void
    {
        $currentPlayer = $this->playerPayloadByIndex($data['players'], $currentUserPlayerIndex);
        $winnerIndex = isset($data['winner_player_index']) ? (int) $data['winner_player_index'] : null;
        $userWon = $winnerIndex !== null && $currentUserPlayerIndex !== null && $winnerIndex === $currentUserPlayerIndex;
        $userDrawn = $winnerIndex === null;
        $playMode = $data['play_mode'] ?? null;
        $rollSource = $data['roll_source_summary'] ?? [];
        $handCounts = $this->handCountsForUser($data, $currentPlayer);
        $bestHand = $this->bestHandForUser($data, $currentPlayer, $currentUserPlayerIndex);

        $stat = DiceTableUserStat::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if (! $stat) {
            $stat = DiceTableUserStat::query()->create(['user_id' => $user->id]);
        }

        $stat->games_played = (int) $stat->games_played + 1;
        $stat->games_won = (int) $stat->games_won + ($userWon ? 1 : 0);
        $stat->games_lost = (int) $stat->games_lost + (! $userWon && ! $userDrawn ? 1 : 0);
        $stat->games_drawn = (int) $stat->games_drawn + ($userDrawn ? 1 : 0);
        $stat->vs_ai_games_played = (int) $stat->vs_ai_games_played + ($playMode === 'vs_ai' ? 1 : 0);
        $stat->vs_ai_games_won = (int) $stat->vs_ai_games_won + ($playMode === 'vs_ai' && $userWon ? 1 : 0);
        $stat->local_games_played = (int) $stat->local_games_played + ($playMode === 'local_players' ? 1 : 0);
        $stat->online_games_played = (int) $stat->online_games_played + (in_array($playMode, ['online', 'online_future'], true) ? 1 : 0);
        $stat->total_rolls = (int) $stat->total_rolls + $this->rollsForUser($data['players'], $currentPlayer);
        $stat->server_rolls = (int) $stat->server_rolls
            + (int) ($rollSource['server'] ?? 0)
            + (int) ($rollSource['server_session'] ?? 0);
        $stat->local_fallback_rolls = (int) $stat->local_fallback_rolls + (int) ($rollSource['local_fallback'] ?? 0);
        $stat->hand_counts = $this->mergeHandCounts($stat->hand_counts, $handCounts);

        if (blank($stat->favorite_game_mode_code)) {
            $stat->favorite_game_mode_code = $summary->game_mode_code;
        }

        if ($bestHand && $this->isBetterHand($bestHand['rank'], $stat->best_dice_poker_hand_rank)) {
            $stat->best_dice_poker_hand_code = $bestHand['code'];
            $stat->best_dice_poker_hand_rank = $bestHand['rank'];
            $stat->best_dice_poker_hand_faces = $bestHand['faces'];
            $stat->best_dice_poker_hand_at = $summary->finished_at ?? now();
        }

        $stat->save();
        $this->updatePlayerProfileTotals($user, $userWon, $userDrawn);
    }

    private function updatePlayerProfileTotals(User $user, bool $userWon, bool $userDrawn): void
    {
        $profile = PlayerProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['display_name' => $user->name],
        );

        $profile->total_games_played = (int) $profile->total_games_played + 1;
        $profile->total_games_won = (int) $profile->total_games_won + ($userWon ? 1 : 0);
        $profile->total_games_lost = (int) $profile->total_games_lost + (! $userWon && ! $userDrawn ? 1 : 0);
        $profile->total_games_drawn = (int) $profile->total_games_drawn + ($userDrawn ? 1 : 0);
        $profile->save();
    }

    private function resolveCurrentUserPlayerIndex(array $players): ?int
    {
        $playerOne = collect($players)->first(
            fn (array $player): bool => (int) $player['player_index'] === 1 && ! (bool) ($player['is_ai'] ?? false),
        );

        if ($playerOne) {
            return 1;
        }

        $firstHuman = collect($players)->first(fn (array $player): bool => ! (bool) ($player['is_ai'] ?? false));

        return $firstHuman ? (int) $firstHuman['player_index'] : null;
    }

    private function playerPayloadByIndex(array $players, ?int $playerIndex): ?array
    {
        if ($playerIndex === null) {
            return null;
        }

        return collect($players)->first(fn (array $player): bool => (int) $player['player_index'] === $playerIndex);
    }

    private function rollsForUser(array $players, ?array $currentPlayer): int
    {
        if ($currentPlayer) {
            return (int) ($currentPlayer['total_rolls'] ?? 0);
        }

        $playerOne = $this->playerPayloadByIndex($players, 1);

        return (int) ($playerOne['total_rolls'] ?? 0);
    }

    private function handCountsForUser(array $data, ?array $currentPlayer): array
    {
        if (is_array($currentPlayer['hand_counts'] ?? null)) {
            return $this->normalizeHandCounts($currentPlayer['hand_counts']);
        }

        return $this->normalizeHandCounts($data['hand_counts'] ?? null);
    }

    private function bestHandForUser(array $data, ?array $currentPlayer, ?int $currentUserPlayerIndex): ?array
    {
        $matchBest = $data['best_hand'] ?? null;

        if (
            is_array($matchBest)
            && $currentUserPlayerIndex !== null
            && isset($matchBest['player_index'])
            && (int) $matchBest['player_index'] === $currentUserPlayerIndex
        ) {
            return $this->normalizeBestHand($matchBest);
        }

        if (filled($currentPlayer['best_hand_code'] ?? null) || filled($currentPlayer['best_hand_rank'] ?? null)) {
            return $this->normalizeBestHand([
                'hand_code' => $currentPlayer['best_hand_code'] ?? null,
                'hand_label' => $currentPlayer['best_hand_label'] ?? null,
                'faces' => $currentPlayer['best_hand_faces'] ?? null,
                'rank' => $currentPlayer['best_hand_rank'] ?? null,
                'player_index' => $currentPlayer['player_index'] ?? null,
            ]);
        }

        if (
            is_array($matchBest)
            && (
                ! isset($matchBest['player_index'])
                || (int) $matchBest['player_index'] === 1
            )
        ) {
            return $this->normalizeBestHand($matchBest);
        }

        return null;
    }

    private function normalizeBestHand(array $hand): ?array
    {
        $rank = $this->resolveHandRank($hand['hand_code'] ?? null, $hand['rank'] ?? null);
        $code = $hand['hand_code'] ?? $this->handCodeForRank($rank);

        if (! $code && $rank === null) {
            return null;
        }

        return [
            'code' => $code,
            'label' => $hand['hand_label'] ?? null,
            'faces' => $hand['faces'] ?? null,
            'rank' => $rank,
            'player_index' => $hand['player_index'] ?? null,
            'round' => $hand['round'] ?? null,
        ];
    }

    private function normalizeHandCounts(?array $counts): array
    {
        return collect(self::HAND_RANKS)
            ->mapWithKeys(fn (int $rank, string $code): array => [
                $code => max(0, (int) ($counts[$code] ?? 0)),
            ])
            ->all();
    }

    private function mergeHandCounts(?array $current, array $incoming): array
    {
        $current = $this->normalizeHandCounts($current);

        return collect(self::HAND_RANKS)
            ->mapWithKeys(fn (int $rank, string $code): array => [
                $code => (int) $current[$code] + (int) ($incoming[$code] ?? 0),
            ])
            ->all();
    }

    private function resolveHandRank(?string $code, mixed $rank): ?int
    {
        if (is_numeric($rank)) {
            return min(8, max(1, (int) $rank));
        }

        if ($code && isset(self::HAND_RANKS[$code])) {
            return self::HAND_RANKS[$code];
        }

        return null;
    }

    private function handCodeForRank(?int $rank): ?string
    {
        if ($rank === null) {
            return null;
        }

        return array_search($rank, self::HAND_RANKS, true) ?: null;
    }

    private function isBetterHand(?int $incomingRank, ?int $currentRank): bool
    {
        return $incomingRank !== null && $incomingRank > (int) ($currentRank ?? 0);
    }

    private function formatUserStats(?DiceTableUserStat $stat): array
    {
        $handCounts = $this->normalizeHandCounts($stat?->hand_counts);

        return [
            'games_played' => (int) ($stat?->games_played ?? 0),
            'games_won' => (int) ($stat?->games_won ?? 0),
            'games_lost' => (int) ($stat?->games_lost ?? 0),
            'games_drawn' => (int) ($stat?->games_drawn ?? 0),
            'vs_ai_games_played' => (int) ($stat?->vs_ai_games_played ?? 0),
            'vs_ai_games_won' => (int) ($stat?->vs_ai_games_won ?? 0),
            'local_games_played' => (int) ($stat?->local_games_played ?? 0),
            'online_games_played' => (int) ($stat?->online_games_played ?? 0),
            'total_rolls' => (int) ($stat?->total_rolls ?? 0),
            'server_rolls' => (int) ($stat?->server_rolls ?? 0),
            'local_fallback_rolls' => (int) ($stat?->local_fallback_rolls ?? 0),
            'best_dice_poker_hand' => [
                'code' => $stat?->best_dice_poker_hand_code,
                'rank' => $stat?->best_dice_poker_hand_rank,
                'faces' => $stat?->best_dice_poker_hand_faces,
                'at' => $stat?->best_dice_poker_hand_at?->toISOString(),
            ],
            'hand_counts' => $handCounts,
        ];
    }

    private function formatMatchSummary(DiceTableMatchSummary $summary): array
    {
        return [
            'id' => $summary->id,
            'uuid' => $summary->uuid,
            'game_mode_code' => $summary->game_mode_code,
            'play_mode' => $summary->play_mode,
            'ai_difficulty' => $summary->ai_difficulty,
            'started_at' => $summary->started_at?->toISOString(),
            'finished_at' => $summary->finished_at?->toISOString(),
            'duration_seconds' => $summary->duration_seconds,
            'player_count' => $summary->player_count,
            'winner_display_name' => $summary->winner_display_name,
            'winner_player_index' => $summary->winner_player_index,
            'best_hand' => [
                'player_index' => $summary->best_hand_player_index,
                'hand_code' => $summary->best_hand_code,
                'hand_label' => $summary->best_hand_label,
                'faces' => $summary->best_hand_faces,
                'rank' => $summary->best_hand_rank,
                'round' => $summary->best_hand_round,
            ],
            'players' => $summary->players
                ->map(fn (DiceTableMatchPlayer $player): array => $this->formatMatchPlayer($player))
                ->values(),
        ];
    }

    private function formatMatchPlayer(DiceTableMatchPlayer $player): array
    {
        return [
            'player_index' => $player->player_index,
            'display_name' => $player->display_name,
            'auth_provider' => $player->auth_provider,
            'is_ai' => (bool) $player->is_ai,
            'final_position' => $player->final_position,
            'rounds_won' => $player->rounds_won,
            'total_rolls' => $player->total_rolls,
            'best_hand' => [
                'hand_code' => $player->best_hand_code,
                'hand_label' => $player->best_hand_label,
                'faces' => $player->best_hand_faces,
                'rank' => $player->best_hand_rank,
            ],
        ];
    }

    private function aggregateHandCounts(mixed $query): array
    {
        $totals = $this->normalizeHandCounts(null);

        $query->get(['hand_counts'])->each(function (DiceTableMatchSummary $summary) use (&$totals): void {
            $totals = $this->mergeHandCounts($totals, $this->normalizeHandCounts($summary->hand_counts));
        });

        return $totals;
    }

    private function bestSummaryHand(?string $gameModeCode = null): ?DiceTableMatchSummary
    {
        return DiceTableMatchSummary::query()
            ->when($gameModeCode, fn ($query) => $query->where('game_mode_code', $gameModeCode))
            ->whereNotNull('best_hand_code')
            ->orderByDesc('best_hand_rank')
            ->latest('finished_at')
            ->latest('created_at')
            ->first();
    }

    private function formatBestHand(?DiceTableMatchSummary $summary): ?array
    {
        if (! $summary) {
            return null;
        }

        return [
            'code' => $summary->best_hand_code,
            'label' => $summary->best_hand_label,
            'rank' => $summary->best_hand_rank,
            'faces' => $summary->best_hand_faces,
            'player_index' => $summary->best_hand_player_index,
            'display_name' => $summary->winner_player_index === $summary->best_hand_player_index
                ? $summary->winner_display_name
                : null,
            'match_uuid' => $summary->uuid,
            'at' => ($summary->finished_at ?? $summary->created_at)?->toISOString(),
        ];
    }

    private function handCountsByPlayMode(): array
    {
        return DiceTableMatchSummary::query()
            ->where('game_mode_code', 'dice_poker')
            ->get(['play_mode', 'hand_counts'])
            ->groupBy(fn (DiceTableMatchSummary $summary): string => $summary->play_mode ?: 'unknown')
            ->map(fn (Collection $summaries): array => $summaries->reduce(
                fn (array $totals, DiceTableMatchSummary $summary): array => $this->mergeHandCounts($totals, $this->normalizeHandCounts($summary->hand_counts)),
                $this->normalizeHandCounts(null),
            ))
            ->all();
    }

    private function rankingSorter(string $type): callable
    {
        return function (DiceTableUserStat $a, DiceTableUserStat $b) use ($type): int {
            return match ($type) {
                'games_played' => [(int) $b->games_played, (int) $b->games_won, (int) $b->total_rolls]
                    <=> [(int) $a->games_played, (int) $a->games_won, (int) $a->total_rolls],
                'best_hand' => [(int) $b->best_dice_poker_hand_rank, (int) $b->games_won, (int) $b->games_played]
                    <=> [(int) $a->best_dice_poker_hand_rank, (int) $a->games_won, (int) $a->games_played],
                'four_of_a_kind', 'five_of_a_kind' => [
                    $this->handCount($b, $type),
                    (int) $b->games_won,
                    (int) $b->games_played,
                ] <=> [
                    $this->handCount($a, $type),
                    (int) $a->games_won,
                    (int) $a->games_played,
                ],
                default => [(int) $b->games_won, (int) $b->games_played, (int) $b->total_rolls]
                    <=> [(int) $a->games_won, (int) $a->games_played, (int) $a->total_rolls],
            };
        };
    }

    private function rankingValue(DiceTableUserStat $stat, string $type): int
    {
        return match ($type) {
            'games_played' => (int) $stat->games_played,
            'best_hand' => (int) ($stat->best_dice_poker_hand_rank ?? 0),
            'four_of_a_kind', 'five_of_a_kind' => $this->handCount($stat, $type),
            default => (int) $stat->games_won,
        };
    }

    private function rankingExtra(DiceTableUserStat $stat, string $type): array
    {
        return [
            'games_played' => (int) $stat->games_played,
            'games_won' => (int) $stat->games_won,
            'best_dice_poker_hand' => [
                'code' => $stat->best_dice_poker_hand_code,
                'rank' => $stat->best_dice_poker_hand_rank,
                'faces' => $stat->best_dice_poker_hand_faces,
                'at' => $stat->best_dice_poker_hand_at?->toISOString(),
            ],
            'hand_count' => in_array($type, ['four_of_a_kind', 'five_of_a_kind'], true)
                ? $this->handCount($stat, $type)
                : null,
        ];
    }

    private function handCount(DiceTableUserStat $stat, string $handCode): int
    {
        return (int) data_get($stat->hand_counts, $handCode, 0);
    }

    private function displayName(?User $user): ?string
    {
        return $user?->playerProfile?->display_name
            ?? $user?->name
            ?? $user?->email;
    }
}
