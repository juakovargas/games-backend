<?php

namespace App\Filament\Resources\GameRooms\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActionsRelationManager extends RelationManager
{
    protected static string $relationship = 'actions';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('participant_slot')->label('Slot'),
                TextColumn::make('user.email')->label('User')->searchable(),
                TextColumn::make('action')->badge()->searchable(),
                TextColumn::make('action_status')->label('Status')->badge(),
                TextColumn::make('client_action_id')->copyable()->toggleable(),
                TextColumn::make('rejection_reason')->wrap(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }
}
