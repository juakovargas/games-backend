<?php

namespace App\Filament\Resources\GameEvents;

use App\Filament\Resources\GameEvents\Pages\ManageGameEvents;
use App\Models\GameEvent;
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

class GameEventResource extends Resource
{
    protected static ?string $model = GameEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 50;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.games');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.game_events.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.game_events.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.game_events.plural_model_label');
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
            Select::make('game_participant_id')
                ->label(__('admin.fields.participant'))
                ->relationship('participant', 'id')
                ->searchable()
                ->preload(),
            Select::make('user_id')
                ->label(__('admin.fields.user'))
                ->relationship('user', 'email')
                ->searchable()
                ->preload(),
            TextInput::make('event_type')
                ->label(__('admin.fields.event_type'))
                ->required()
                ->maxLength(255),
            TextInput::make('event_name')
                ->label(__('admin.fields.event_name'))
                ->required()
                ->maxLength(255),
            KeyValue::make('payload')
                ->label(__('admin.fields.payload')),
            DateTimePicker::make('occurred_at')
                ->label(__('admin.fields.occurred_at'))
                ->required(),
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
                TextColumn::make('event_type')
                    ->label(__('admin.fields.event_type'))
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('event_name')
                    ->label(__('admin.fields.event_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.email')
                    ->label(__('admin.fields.email')),
                TextColumn::make('occurred_at')
                    ->label(__('admin.fields.occurred_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('event_type')
                    ->label(__('admin.fields.event_type'))
                    ->options(fn (): array => GameEvent::query()
                        ->distinct()
                        ->orderBy('event_type')
                        ->pluck('event_type', 'event_type')
                        ->all()),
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
            'index' => ManageGameEvents::route('/'),
        ];
    }
}
