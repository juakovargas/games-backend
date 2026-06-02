<?php

namespace App\Filament\Resources\GameModes;

use App\Filament\Resources\GameModes\Pages\ManageGameModes;
use App\Models\GameMode;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class GameModeResource extends Resource
{
    protected static ?string $model = GameMode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.games');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.game_modes.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.game_modes.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.game_modes.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('game_id')
                ->label(__('admin.fields.game'))
                ->relationship('game', 'name')
                ->required()
                ->searchable()
                ->preload(),
            TextInput::make('code')
                ->label(__('admin.fields.code'))
                ->required()
                ->maxLength(255),
            TextInput::make('name')
                ->label(__('admin.fields.name'))
                ->required()
                ->maxLength(255),
            Textarea::make('description')
                ->label(__('admin.fields.description')),
            TextInput::make('min_players')
                ->label(__('admin.fields.min_players'))
                ->numeric()
                ->default(1)
                ->required(),
            TextInput::make('max_players')
                ->label(__('admin.fields.max_players'))
                ->numeric()
                ->default(2)
                ->required(),
            Toggle::make('is_active')
                ->label(__('admin.fields.is_active'))
                ->default(true),
            KeyValue::make('settings')
                ->label(__('admin.fields.settings')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('game.name')
                    ->label(__('admin.fields.game'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('admin.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('min_players')
                    ->label(__('admin.fields.min_players'))
                    ->numeric(),
                TextColumn::make('max_players')
                    ->label(__('admin.fields.max_players'))
                    ->numeric(),
                IconColumn::make('is_active')
                    ->label(__('admin.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('game_id')
                    ->label(__('admin.fields.game'))
                    ->relationship('game', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label(__('admin.fields.is_active')),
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
            'index' => ManageGameModes::route('/'),
        ];
    }
}
