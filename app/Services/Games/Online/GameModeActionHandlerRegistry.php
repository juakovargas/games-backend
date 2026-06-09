<?php

namespace App\Services\Games\Online;

use App\Contracts\GameModeActionHandlerInterface;
use App\Services\Games\DiceTable\Online\DicePokerOnlineActionHandler;
use Illuminate\Validation\ValidationException;

class GameModeActionHandlerRegistry
{
    /** @var array<string, GameModeActionHandlerInterface> */
    private array $handlers;

    public function __construct(DicePokerOnlineActionHandler $dicePoker)
    {
        $this->handlers = [
            'dice_poker' => $dicePoker,
        ];
    }

    public function has(string $gameModeCode): bool
    {
        return isset($this->handlers[$gameModeCode]);
    }

    public function for(string $gameModeCode): GameModeActionHandlerInterface
    {
        if (! $this->has($gameModeCode)) {
            throw ValidationException::withMessages([
                'game_mode_code' => ['Online play is not available for this game mode yet.'],
            ]);
        }

        return $this->handlers[$gameModeCode];
    }
}
