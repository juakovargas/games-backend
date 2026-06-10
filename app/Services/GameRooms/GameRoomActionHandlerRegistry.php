<?php

namespace App\Services\GameRooms;

use App\Contracts\GameRoomActionHandlerInterface;
use App\Services\Games\DiceTable\Online\DicePokerRoomActionHandler;
use Illuminate\Validation\ValidationException;

class GameRoomActionHandlerRegistry
{
    /** @var list<GameRoomActionHandlerInterface> */
    private array $handlers;

    public function __construct(DicePokerRoomActionHandler $dicePoker)
    {
        $this->handlers = [$dicePoker];
    }

    public function has(string $gameCode, ?string $gameModeCode): bool
    {
        return collect($this->handlers)->contains(
            fn (GameRoomActionHandlerInterface $handler): bool => $handler->supports($gameCode, $gameModeCode),
        );
    }

    public function for(string $gameCode, ?string $gameModeCode): GameRoomActionHandlerInterface
    {
        $handler = collect($this->handlers)->first(
            fn (GameRoomActionHandlerInterface $candidate): bool => $candidate->supports($gameCode, $gameModeCode),
        );

        if (! $handler) {
            throw ValidationException::withMessages([
                'game_mode_code' => ['Online rooms are not available for this game mode yet.'],
            ]);
        }

        return $handler;
    }
}
