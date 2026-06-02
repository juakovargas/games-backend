<?php

namespace App\Filament\Resources\Games;

use App\Filament\Pages\ApiTesting;
use App\Filament\Pages\GeneralStats;
use App\Filament\Resources\DiceRolls\DiceRollResource;
use App\Filament\Resources\Games\Pages\ManageGames;
use App\Filament\Resources\GameSessions\GameSessionResource;
use App\Models\Game;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class GameResource extends Resource
{
    protected static ?string $model = Game::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.games');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.games.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.games.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.games.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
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
            Toggle::make('is_active')
                ->label(__('admin.fields.is_active'))
                ->default(true),
            KeyValue::make('metadata')
                ->label(__('admin.fields.metadata')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('admin.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('admin.fields.is_active'))
                    ->boolean(),
                TextColumn::make('modes_count')
                    ->label(__('admin.fields.modes'))
                    ->counts('modes')
                    ->sortable(),
                TextColumn::make('sessions_count')
                    ->label(__('admin.fields.sessions'))
                    ->counts('sessions')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('admin.fields.is_active')),
            ])
            ->recordActions([
                Action::make('view_statistics')
                    ->label(__('admin.actions.view_statistics'))
                    ->icon(Heroicon::OutlinedChartBar)
                    ->button()
                    ->url(fn (Game $record): string => GeneralStats::getUrl([
                        'game_id' => $record->id,
                        'game' => $record->code,
                    ])),
                Action::make('test_api')
                    ->label(__('admin.actions.test_api'))
                    ->icon(Heroicon::OutlinedCommandLine)
                    ->button()
                    ->color('warning')
                    ->url(fn (Game $record): string => ApiTesting::getUrl([
                        'game_id' => $record->id,
                        'game' => $record->code,
                    ])),
                Action::make('view_sessions')
                    ->label(__('admin.actions.view_sessions'))
                    ->icon(Heroicon::OutlinedPlayCircle)
                    ->button()
                    ->color('info')
                    ->url(fn (Game $record): string => GameSessionResource::getUrl('index', [
                        'filters' => ['game_id' => ['value' => $record->id]],
                        'game_id' => $record->id,
                        'game' => $record->code,
                    ])),
                Action::make('view_dice_rolls')
                    ->label(__('admin.actions.view_dice_rolls'))
                    ->icon(Heroicon::OutlinedCubeTransparent)
                    ->button()
                    ->color('success')
                    ->url(fn (Game $record): string => DiceRollResource::getUrl('index', [
                        'filters' => ['game_id' => ['value' => $record->id]],
                        'game_id' => $record->id,
                        'game' => $record->code,
                    ])),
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
            'index' => ManageGames::route('/'),
        ];
    }
}
