<?php

namespace App\Filament\Resources\GameRooms\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participants';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('participant_slot')->label('Slot')->sortable(),
                TextColumn::make('display_name')->searchable(),
                TextColumn::make('user.email')->label('User')->searchable(),
                TextColumn::make('status')->badge(),
                IconColumn::make('is_host')->boolean(),
                IconColumn::make('is_ai')->boolean(),
                TextColumn::make('last_seen_at')->dateTime(),
            ])
            ->defaultSort('participant_slot');
    }
}
