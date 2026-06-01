<?php

namespace App\Filament\Resources\DiceRolls\Pages;

use App\Filament\Resources\DiceRolls\DiceRollResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDiceRolls extends ManageRecords
{
    protected static string $resource = DiceRollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
