<?php

namespace App\Filament\Resources\DiceRolls\Pages;

use App\Filament\Resources\DiceRolls\DiceRollResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDiceRolls extends ManageRecords
{
    protected static string $resource = DiceRollResource::class;

    public function mount(): void
    {
        parent::mount();

        if (filled(request('game_id'))) {
            $this->tableFilters ??= [];
            $this->tableFilters['game_id']['value'] = request('game_id');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
