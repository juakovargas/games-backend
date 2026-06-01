<?php

namespace App\Filament\Resources\GameParticipants;

use App\Filament\Resources\GameParticipants\Pages\ManageGameParticipants;
use App\Models\GameParticipant;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GameParticipantResource extends Resource
{
    protected static ?string $model = GameParticipant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 40;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.games');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.game_participants.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.game_participants.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.game_participants.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('game_session_id')
                ->label(__('admin.fields.session'))
                ->relationship('session', 'uuid')
                ->required()
                ->searchable()
                ->preload(),
            Select::make('user_id')
                ->label(__('admin.fields.user'))
                ->relationship('user', 'email')
                ->searchable()
                ->preload(),
            TextInput::make('guest_name')
                ->label(__('admin.fields.guest_name'))
                ->maxLength(255),
            TextInput::make('player_number')
                ->label(__('admin.fields.player_number'))
                ->numeric(),
            Select::make('status')
                ->label(__('admin.fields.status'))
                ->options(self::statusOptions())
                ->required(),
            TextInput::make('score')
                ->label(__('admin.fields.score'))
                ->numeric()
                ->default(0),
            DateTimePicker::make('joined_at')
                ->label(__('admin.fields.joined_at')),
            DateTimePicker::make('left_at')
                ->label(__('admin.fields.left_at')),
            KeyValue::make('metadata')
                ->label(__('admin.fields.metadata')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('session.uuid')
                    ->label(__('admin.fields.session'))
                    ->copyable()
                    ->searchable(),
                TextColumn::make('user.email')
                    ->label(__('admin.fields.email'))
                    ->searchable(),
                TextColumn::make('guest_name')
                    ->label(__('admin.fields.guest_name')),
                TextColumn::make('player_number')
                    ->label(__('admin.fields.player_number'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("admin.status.participants.{$state}")),
                TextColumn::make('score')
                    ->label(__('admin.fields.score'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('joined_at')
                    ->label(__('admin.fields.joined_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.fields.status'))
                    ->options(self::statusOptions()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGameParticipants::route('/'),
        ];
    }

    private static function statusOptions(): array
    {
        return collect(GameParticipant::STATUSES)
            ->mapWithKeys(fn (string $status): array => [$status => __("admin.status.participants.{$status}")])
            ->all();
    }
}
