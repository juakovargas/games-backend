<?php

namespace App\Filament\Resources\GameParticipants\Pages;

use App\Filament\Resources\GameParticipants\GameParticipantResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGameParticipants extends ManageRecords
{
    protected static string $resource = GameParticipantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
