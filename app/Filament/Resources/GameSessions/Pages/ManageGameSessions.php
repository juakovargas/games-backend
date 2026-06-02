<?php

namespace App\Filament\Resources\GameSessions\Pages;

use App\Filament\Resources\GameSessions\GameSessionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGameSessions extends ManageRecords
{
    protected static string $resource = GameSessionResource::class;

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
