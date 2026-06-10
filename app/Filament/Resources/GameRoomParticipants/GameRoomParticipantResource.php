<?php

namespace App\Filament\Resources\GameRoomParticipants;

use App\Filament\Resources\GameRoomParticipants\Pages\ManageGameRoomParticipants;
use App\Models\GameRoomParticipant;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GameRoomParticipantResource extends Resource
{
    protected static ?string $model = GameRoomParticipant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 33;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.games');
    }

    public static function getNavigationLabel(): string
    {
        return 'Room participants';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('uuid')->copyable(),
            TextEntry::make('room.room_code')->label('Room'),
            TextEntry::make('user.email')->label('User'),
            TextEntry::make('display_name'),
            TextEntry::make('participant_slot')->label('Slot'),
            TextEntry::make('participant_type')->badge(),
            TextEntry::make('status')->badge(),
            IconEntry::make('is_host')->boolean(),
            IconEntry::make('is_ai')->boolean(),
            TextEntry::make('joined_at')->dateTime(),
            TextEntry::make('left_at')->dateTime(),
            TextEntry::make('last_seen_at')->dateTime(),
            TextEntry::make('metadata')
                ->formatStateUsing(fn (mixed $state): string => json_encode(
                    $state ?? [],
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
                ) ?: '{}')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('room.room_code')->label('Room')->searchable(),
                TextColumn::make('display_name')->searchable(),
                TextColumn::make('user.email')->label('User')->searchable(),
                TextColumn::make('participant_slot')->label('Slot')->sortable(),
                TextColumn::make('status')->badge(),
                IconColumn::make('is_host')->boolean(),
                TextColumn::make('last_seen_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'joined' => 'Joined',
                    'ready' => 'Ready',
                    'disconnected' => 'Disconnected',
                    'left' => 'Left',
                ]),
            ])
            ->recordActions([ViewAction::make()])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGameRoomParticipants::route('/'),
        ];
    }
}
