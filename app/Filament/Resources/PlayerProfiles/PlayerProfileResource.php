<?php

namespace App\Filament\Resources\PlayerProfiles;

use App\Filament\Resources\PlayerProfiles\Pages\ManagePlayerProfiles;
use App\Models\PlayerProfile;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlayerProfileResource extends Resource
{
    protected static ?string $model = PlayerProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.users');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.player_profiles.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.player_profiles.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.player_profiles.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label(__('admin.fields.user'))
                ->relationship('user', 'email')
                ->required()
                ->searchable()
                ->preload(),
            TextInput::make('display_name')
                ->label(__('admin.fields.display_name'))
                ->required()
                ->maxLength(255),
            TextInput::make('avatar_url')
                ->label(__('admin.fields.avatar_url'))
                ->url()
                ->maxLength(2048),
            TextInput::make('country')
                ->label(__('admin.fields.country'))
                ->maxLength(2),
            TextInput::make('language')
                ->label(__('admin.fields.language'))
                ->maxLength(10),
            TextInput::make('total_games_played')
                ->label(__('admin.fields.total_games_played'))
                ->numeric()
                ->default(0),
            TextInput::make('total_games_won')
                ->label(__('admin.fields.total_games_won'))
                ->numeric()
                ->default(0),
            TextInput::make('total_games_lost')
                ->label(__('admin.fields.total_games_lost'))
                ->numeric()
                ->default(0),
            TextInput::make('total_games_drawn')
                ->label(__('admin.fields.total_games_drawn'))
                ->numeric()
                ->default(0),
            KeyValue::make('metadata')
                ->label(__('admin.fields.metadata')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.email')
                    ->label(__('admin.fields.email'))
                    ->searchable(),
                TextColumn::make('display_name')
                    ->label(__('admin.fields.display_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('country')
                    ->label(__('admin.fields.country')),
                TextColumn::make('language')
                    ->label(__('admin.fields.language')),
                TextColumn::make('total_games_played')
                    ->label(__('admin.fields.total_games_played'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label(__('admin.fields.updated_at'))
                    ->dateTime()
                    ->sortable(),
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
            'index' => ManagePlayerProfiles::route('/'),
        ];
    }
}
