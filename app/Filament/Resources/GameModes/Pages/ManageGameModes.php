<?php

namespace App\Filament\Resources\GameModes\Pages;

use App\Filament\Resources\GameModes\GameModeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGameModes extends ManageRecords
{
    protected static string $resource = GameModeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
