<?php

namespace App\Filament\Resources\GameRooms;

use App\Filament\Resources\GameRooms\Pages\ListGameRooms;
use App\Filament\Resources\GameRooms\Pages\ViewGameRoom;
use App\Filament\Resources\GameRooms\RelationManagers\ActionsRelationManager;
use App\Filament\Resources\GameRooms\RelationManagers\ParticipantsRelationManager;
use App\Filament\Resources\GameRooms\RelationManagers\StatesRelationManager;
use App\Models\GameRoom;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GameRoomResource extends Resource
{
    protected static ?string $model = GameRoom::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?int $navigationSort = 32;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.games');
    }

    public static function getNavigationLabel(): string
    {
        return 'Game rooms';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('room_code')->label('Room code')->copyable(),
            TextEntry::make('uuid')->label('Room UUID')->copyable(),
            TextEntry::make('game_code')->label('Game'),
            TextEntry::make('game_mode_code')->label('Game mode'),
            TextEntry::make('owner.email')->label('Owner'),
            TextEntry::make('status')->badge(),
            TextEntry::make('visibility')->badge(),
            TextEntry::make('players')->state(
                fn (GameRoom $record): string => "{$record->current_players} / {$record->max_players}",
            ),
            TextEntry::make('currentState.version')->label('Current state version'),
            TextEntry::make('currentState.current_participant_slot')->label('Current slot'),
            TextEntry::make('last_activity_at')->dateTime(),
            TextEntry::make('created_at')->dateTime(),
            TextEntry::make('rules')
                ->formatStateUsing(fn (mixed $state): string => self::json($state))
                ->columnSpanFull(),
            TextEntry::make('settings')
                ->formatStateUsing(fn (mixed $state): string => self::json($state))
                ->columnSpanFull(),
            TextEntry::make('metadata')
                ->formatStateUsing(fn (mixed $state): string => self::json($state))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('room_code')->label('Room code')->searchable()->copyable(),
                TextColumn::make('game_code')->label('Game')->searchable()->sortable(),
                TextColumn::make('game_mode_code')->label('Mode')->searchable(),
                TextColumn::make('owner.email')->label('Owner')->searchable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('visibility')->badge(),
                TextColumn::make('players')
                    ->state(fn (GameRoom $record): string => "{$record->current_players} / {$record->max_players}")
                    ->label('Players'),
                TextColumn::make('created_at')->dateTime()->sortable(),
                TextColumn::make('last_activity_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'waiting' => 'Waiting',
                    'ready' => 'Ready',
                    'active' => 'Active',
                    'finished' => 'Finished',
                    'cancelled' => 'Cancelled',
                    'abandoned' => 'Abandoned',
                ]),
                SelectFilter::make('visibility')->options([
                    'private' => 'Private',
                    'public_future' => 'Public (future)',
                    'friends_future' => 'Friends (future)',
                ]),
            ])
            ->recordActions([ViewAction::make()])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            ParticipantsRelationManager::class,
            StatesRelationManager::class,
            ActionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGameRooms::route('/'),
            'view' => ViewGameRoom::route('/{record}'),
        ];
    }

    private static function json(mixed $value): string
    {
        return json_encode($value ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}';
    }
}
