<?php

namespace App\Filament\Resources\PlayerProfiles\Pages;

use App\Filament\Resources\PlayerProfiles\PlayerProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePlayerProfiles extends ManageRecords
{
    protected static string $resource = PlayerProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
