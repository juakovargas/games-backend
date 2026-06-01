<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.users');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.users.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.users.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.users.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('admin.fields.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(__('admin.fields.email'))
                    ->email()
                    ->required()
                    ->maxLength(255),
                TextInput::make('password')
                    ->label(__('admin.fields.password'))
                    ->password()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->maxLength(255),
                DateTimePicker::make('last_seen_at')
                    ->label(__('admin.fields.last_seen_at')),
                Select::make('current_game_id')
                    ->label(__('admin.fields.current_game'))
                    ->relationship('currentGame', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('current_session_id')
                    ->label(__('admin.fields.current_session'))
                    ->relationship('currentSession', 'uuid')
                    ->searchable()
                    ->preload(),
                Toggle::make('is_admin')
                    ->label(__('admin.fields.is_admin')),
                Toggle::make('is_blocked')
                    ->label(__('admin.fields.is_blocked')),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('admin.fields.email'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('playerProfile.display_name')
                    ->label(__('admin.fields.display_name'))
                    ->searchable(),
                TextColumn::make('currentGame.name')
                    ->label(__('admin.fields.current_game')),
                TextColumn::make('currentSession.uuid')
                    ->label(__('admin.fields.current_session'))
                    ->toggleable(),
                TextColumn::make('last_seen_at')
                    ->label(__('admin.fields.last_seen_at'))
                    ->dateTime()
                    ->sortable(),
                IconColumn::make('is_admin')
                    ->label(__('admin.fields.is_admin'))
                    ->boolean(),
                IconColumn::make('is_blocked')
                    ->label(__('admin.fields.is_blocked'))
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_admin')
                    ->label(__('admin.fields.is_admin')),
                TernaryFilter::make('is_blocked')
                    ->label(__('admin.fields.is_blocked')),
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
            'index' => ManageUsers::route('/'),
        ];
    }
}
