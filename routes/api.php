<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DiceRollController;
use App\Http\Controllers\Api\V1\DiceTableMatchSummaryController;
use App\Http\Controllers\Api\V1\GameController;
use App\Http\Controllers\Api\V1\GameRoomController;
use App\Http\Controllers\Api\V1\GameSessionController;
use App\Http\Controllers\Api\V1\MeController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['game_client', 'throttle:api-default'])->group(function (): void {
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:api-register');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:api-login');

    Route::get('/games', [GameController::class, 'index']);
    Route::get('/games/{game:code}', [GameController::class, 'show']);
    Route::get('/games/{game:code}/modes', [GameController::class, 'modes']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
    });

    Route::middleware(['auth:sanctum', 'not_blocked'])->group(function (): void {
        Route::get('/me', [MeController::class, 'show']);
        Route::put('/me/profile', [MeController::class, 'updateProfile']);
        Route::post('/me/ping', [MeController::class, 'ping'])->middleware('throttle:api-ping');

        Route::post('/dice/roll', [DiceRollController::class, 'genericRoll'])->middleware('throttle:api-dice-roll');

        Route::post('/sessions', [GameSessionController::class, 'store'])->middleware('throttle:api-session');
        Route::get('/sessions/{uuid}', [GameSessionController::class, 'show']);
        Route::post('/sessions/{uuid}/join', [GameSessionController::class, 'join'])->middleware('throttle:api-session');
        Route::post('/sessions/{uuid}/leave', [GameSessionController::class, 'leave']);
        Route::post('/sessions/{uuid}/start', [GameSessionController::class, 'start'])->middleware('throttle:api-session');
        Route::post('/sessions/{uuid}/finish', [GameSessionController::class, 'finish'])->middleware('throttle:api-session');
        Route::post('/sessions/{uuid}/dice/roll', [DiceRollController::class, 'sessionRoll'])->middleware('throttle:api-dice-roll');

        Route::post('/dice-table/sessions/{uuid}/roll', [DiceRollController::class, 'roll'])
            ->middleware('throttle:api-dice-roll');
        Route::get('/dice-table/sessions/{uuid}/rolls', [DiceRollController::class, 'index']);

        Route::post('/dice-table/matches/summary', [DiceTableMatchSummaryController::class, 'store']);
        Route::get('/dice-table/me/stats', [DiceTableMatchSummaryController::class, 'myStats']);
        Route::get('/dice-table/me/matches', [DiceTableMatchSummaryController::class, 'myMatches']);
        Route::get('/dice-table/stats/global', [DiceTableMatchSummaryController::class, 'globalStats']);
        Route::get('/dice-table/stats/dice-poker/hands', [DiceTableMatchSummaryController::class, 'dicePokerHandStats']);
        Route::get('/dice-table/rankings', [DiceTableMatchSummaryController::class, 'rankings']);

        Route::post('/game-rooms', [GameRoomController::class, 'store'])
            ->middleware('throttle:api-session');
        Route::post('/game-rooms/{roomCode}/join', [GameRoomController::class, 'join'])
            ->middleware('throttle:api-session');
        Route::get('/game-rooms/{roomUuid}/state', [GameRoomController::class, 'state']);
        Route::post('/game-rooms/{roomUuid}/actions', [GameRoomController::class, 'action'])
            ->middleware('throttle:api-dice-roll');
        Route::post('/game-rooms/{roomUuid}/leave', [GameRoomController::class, 'leave'])
            ->middleware('throttle:api-session');

        Route::post('/dice-table/rooms', [GameRoomController::class, 'store'])
            ->middleware('throttle:api-session');
        Route::post('/dice-table/rooms/{roomCode}/join', [GameRoomController::class, 'join'])
            ->middleware('throttle:api-session');
        Route::get('/dice-table/sessions/{sessionUuid}/state', [GameRoomController::class, 'stateBySession']);
        Route::post('/dice-table/sessions/{sessionUuid}/actions', [GameRoomController::class, 'actionBySession'])
            ->middleware('throttle:api-dice-roll');
        Route::post('/dice-table/sessions/{sessionUuid}/leave', [GameRoomController::class, 'leaveBySession'])
            ->middleware('throttle:api-session');
    });
});
