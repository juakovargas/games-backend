<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RollDiceRequest;
use App\Http\Resources\Api\V1\DiceRollResource;
use App\Models\DiceRoll;
use App\Models\GameParticipant;
use App\Models\GameSession;
use App\Services\ClientActivityLogger;
use App\Services\Games\DiceTable\DiceRollService;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiceRollController extends Controller
{
    use ApiResponse;

    public function genericRoll(RollDiceRequest $request, DiceRollService $service, ClientActivityLogger $activityLogger): JsonResponse
    {
        $game = $activityLogger->resolveGame($request);
        $roll = $service->rollStandalone($request->user(), $request->validated(), $game);
        $roll->loadMissing('session.game');

        $activityLogger->record(
            $request,
            '/api/v1/dice/roll',
            201,
            [
                'roll_uuid' => $roll->roll_uuid,
                'dice_type' => $roll->dice_type,
                'dice_count' => $roll->dice_count,
                'dice_sides' => $roll->dice_sides,
                'combination_name' => $roll->combination_name,
            ],
            $request->user(),
            $game ?? $roll->session?->game,
            $roll->session,
        );

        return $this->success(new DiceRollResource($roll), 'Dice rolled.', 201);
    }

    public function sessionRoll(string $uuid, RollDiceRequest $request, DiceRollService $service, ClientActivityLogger $activityLogger): JsonResponse
    {
        $session = GameSession::query()
            ->where('uuid', $uuid)
            ->with(['game', 'participants'])
            ->firstOrFail();

        $roll = $service->rollForSession($session, $request->user(), $request->validated());

        $activityLogger->record(
            $request,
            "/api/v1/sessions/{$uuid}/dice/roll",
            201,
            [
                'roll_uuid' => $roll->roll_uuid,
                'dice_type' => $roll->dice_type,
                'dice_count' => $roll->dice_count,
                'dice_sides' => $roll->dice_sides,
                'combination_name' => $roll->combination_name,
            ],
            $request->user(),
            $session->game,
            $session,
        );

        return $this->success(new DiceRollResource($roll), 'Dice rolled.', 201);
    }

    public function roll(string $uuid, RollDiceRequest $request, DiceRollService $service, ClientActivityLogger $activityLogger): JsonResponse
    {
        $session = $this->findDiceTableSession($uuid);
        $roll = $service->roll($session, $request->user(), $request->validated());

        $activityLogger->record(
            $request,
            "/api/v1/dice-table/sessions/{$uuid}/roll",
            201,
            [
                'roll_uuid' => $roll->roll_uuid,
                'dice_type' => $roll->dice_type,
                'dice_count' => $roll->dice_count,
                'dice_sides' => $roll->dice_sides,
                'combination_name' => $roll->combination_name,
            ],
            $request->user(),
            $session->game,
            $session,
        );

        return $this->success(new DiceRollResource($roll), 'Dice rolled.', 201);
    }

    public function index(string $uuid, Request $request): JsonResponse
    {
        $session = $this->findDiceTableSession($uuid);
        $this->ensureParticipantOrCreator($session, $request->user());

        $rolls = $session->diceRolls()
            ->with('user.playerProfile')
            ->orderBy('roll_index')
            ->orderBy('rolled_at')
            ->get();

        return $this->success(DiceRollResource::collection($rolls));
    }

    public function myStats(Request $request): JsonResponse
    {
        $user = $request->user();

        $baseQuery = DiceRoll::query()
            ->where('user_id', $user->id)
            ->whereHas('session.game', fn ($query) => $query->where('code', 'dice-table'));

        $combinationCounts = (clone $baseQuery)
            ->select('combination_name', DB::raw('count(*) as total'))
            ->groupBy('combination_name')
            ->orderByDesc('total')
            ->get()
            ->map(fn (DiceRoll $roll) => [
                'combination_name' => $roll->combination_name,
                'total' => (int) $roll->total,
            ]);

        return $this->success([
            'total_rolls' => (clone $baseQuery)->count(),
            'sessions_played' => (clone $baseQuery)->distinct('game_session_id')->count('game_session_id'),
            'combination_counts' => $combinationCounts,
            'latest_rolls' => DiceRollResource::collection(
                (clone $baseQuery)->latest('rolled_at')->limit(10)->get(),
            )->resolve($request),
        ]);
    }

    private function findDiceTableSession(string $uuid): GameSession
    {
        $session = GameSession::query()
            ->where('uuid', $uuid)
            ->with(['game', 'participants'])
            ->firstOrFail();

        if ($session->game?->code !== 'dice-table') {
            throw ValidationException::withMessages([
                'session' => ['This endpoint only accepts Dice Table sessions.'],
            ]);
        }

        return $session;
    }

    private function ensureParticipantOrCreator(GameSession $session, mixed $user): void
    {
        if ((int) $session->created_by_user_id === (int) $user->id) {
            return;
        }

        $isParticipant = $session->participants()
            ->where('user_id', $user->id)
            ->whereNotIn('status', [GameParticipant::STATUS_LEFT, GameParticipant::STATUS_DISCONNECTED])
            ->exists();

        if (! $isParticipant) {
            throw new AuthorizationException('You are not allowed to read this session.');
        }
    }
}
