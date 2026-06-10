<?php

namespace App\Filament\Resources\GameRoomStates;

use App\Filament\Resources\GameRoomStates\Pages\ManageGameRoomStates;
use App\Models\GameRoomState;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GameRoomStateResource extends Resource
{
    protected static ?string $model = GameRoomState::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?int $navigationSort = 34;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.games');
    }

    public static function getNavigationLabel(): string
    {
        return 'Room states';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('room.room_code')->label('Room'),
            TextEntry::make('uuid')->copyable(),
            TextEntry::make('gameSession.uuid')->label('Session UUID')->copyable(),
            TextEntry::make('status')->badge(),
            TextEntry::make('version'),
            TextEntry::make('current_participant_slot')->label('Current slot'),
            TextEntry::make('round_index')->label('Round'),
            TextEntry::make('turn_index')->label('Turn'),
            TextEntry::make('action_index')->label('Actions'),
            TextEntry::make('allowed_actions')
                ->formatStateUsing(fn (mixed $state): string => self::json($state))
                ->columnSpanFull(),
            TextEntry::make('state')
                ->formatStateUsing(fn (mixed $state): string => self::json($state))
                ->columnSpanFull(),
            TextEntry::make('public_state')
                ->formatStateUsing(fn (mixed $state): string => self::json($state))
                ->columnSpanFull(),
            TextEntry::make('private_state')
                ->formatStateUsing(fn (mixed $state): string => self::json($state))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('room.room_code')->label('Room')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('version')->numeric()->sortable(),
                TextColumn::make('current_participant_slot')->label('Current slot'),
                TextColumn::make('round_index')->label('Round'),
                TextColumn::make('turn_index')->label('Turn'),
                TextColumn::make('allowed_actions')
                    ->formatStateUsing(fn (mixed $state): string => implode(', ', $state ?? [])),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'waiting' => 'Waiting',
                    'active' => 'Active',
                    'finished' => 'Finished',
                    'cancelled' => 'Cancelled',
                ]),
            ])
            ->recordActions([ViewAction::make()])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGameRoomStates::route('/'),
        ];
    }

    private static function json(mixed $value): string
    {
        return json_encode($value ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}';
    }
}
