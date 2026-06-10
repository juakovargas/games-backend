<?php

namespace App\Filament\Resources\GameRoomParticipants\Pages;

use App\Filament\Resources\GameRoomParticipants\GameRoomParticipantResource;
use Filament\Resources\Pages\ManageRecords;

class ManageGameRoomParticipants extends ManageRecords
{
    protected static string $resource = GameRoomParticipantResource::class;
}
