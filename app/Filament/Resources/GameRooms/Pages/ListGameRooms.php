<?php

namespace App\Filament\Resources\GameRooms\Pages;

use App\Filament\Resources\GameRooms\GameRoomResource;
use Filament\Resources\Pages\ListRecords;

class ListGameRooms extends ListRecords
{
    protected static string $resource = GameRoomResource::class;
}
