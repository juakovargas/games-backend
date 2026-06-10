<?php

namespace App\Filament\Resources\GameRoomActions;

use App\Filament\Resources\GameRoomActions\Pages\ManageGameRoomActions;
use App\Models\GameRoomAction;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GameRoomActionResource extends Resource
{
    protected static ?string $model = GameRoomAction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?int $navigationSort = 35;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.games');
    }

    public static function getNavigationLabel(): string
    {
        return 'Room actions';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('room.room_code')->label('Room'),
            TextEntry::make('uuid')->copyable(),
            TextEntry::make('user.email')->label('User'),
            TextEntry::make('participant.display_name')->label('Participant'),
            TextEntry::make('participant_slot')->label('Slot'),
            TextEntry::make('action')->badge(),
            TextEntry::make('action_status')->label('Status')->badge(),
            TextEntry::make('client_action_id')->copyable(),
            TextEntry::make('state_before_version'),
            TextEntry::make('state_after_version'),
            TextEntry::make('rejection_reason')->columnSpanFull(),
            TextEntry::make('request_payload')
                ->formatStateUsing(fn (mixed $state): string => self::json($state))
                ->columnSpanFull(),
            TextEntry::make('result_payload')
                ->formatStateUsing(fn (mixed $state): string => self::json($state))
                ->columnSpanFull(),
            TextEntry::make('created_at')->dateTime(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('room.room_code')->label('Room')->searchable(),
                TextColumn::make('user.email')->label('User')->searchable(),
                TextColumn::make('participant_slot')->label('Slot'),
                TextColumn::make('action')->badge()->searchable(),
                TextColumn::make('action_status')->label('Status')->badge(),
                TextColumn::make('client_action_id')->copyable()->toggleable(),
                TextColumn::make('rejection_reason')->wrap()->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('action_status')->options([
                    'accepted' => 'Accepted',
                    'rejected' => 'Rejected',
                    'ignored' => 'Ignored',
                    'failed' => 'Failed',
                ]),
            ])
            ->recordActions([ViewAction::make()])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGameRoomActions::route('/'),
        ];
    }

    private static function json(mixed $value): string
    {
        return json_encode($value ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}';
    }
}
