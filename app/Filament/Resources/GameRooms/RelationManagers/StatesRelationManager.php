<?php

namespace App\Filament\Resources\GameRooms\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StatesRelationManager extends RelationManager
{
    protected static string $relationship = 'states';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('uuid')->copyable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('version')->numeric()->sortable(),
                TextColumn::make('current_participant_slot')->label('Current slot'),
                TextColumn::make('round_index')->label('Round'),
                TextColumn::make('turn_index')->label('Turn'),
                TextColumn::make('allowed_actions')
                    ->formatStateUsing(fn (mixed $state): string => implode(', ', $state ?? [])),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }
}
