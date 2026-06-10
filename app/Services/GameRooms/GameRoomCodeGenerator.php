<?php

namespace App\Services\GameRooms;

use App\Models\GameRoom;
use RuntimeException;

class GameRoomCodeGenerator
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function generate(): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = '';

            for ($index = 0; $index < 6; $index++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }

            if (! GameRoom::query()->where('room_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('A unique room code could not be generated.');
    }
}
