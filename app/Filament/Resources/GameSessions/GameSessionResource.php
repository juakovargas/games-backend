<?php

namespace App\Filament\Resources\GameSessions;

use App\Filament\Resources\GameSessions\Pages\ManageGameSessions;
use App\Models\GameSession;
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

class GameSessionResource extends Resource
{
    protected static ?string $model = GameSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?int $navigationSort = 30;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.games');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.game_sessions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.game_sessions.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.game_sessions.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('uuid')
                ->label(__('admin.fields.uuid'))
                ->maxLength(36),
            Select::make('game_id')
                ->label(__('admin.fields.game'))
                ->relationship('game', 'name')
                ->required()
                ->searchable()
                ->preload(),
            Select::make('game_mode_id')
                ->label(__('admin.fields.game_mode'))
                ->relationship('mode', 'name')
                ->searchable()
                ->preload(),
            Select::make('status')
                ->label(__('admin.fields.status'))
                ->options(self::statusOptions())
                ->required(),
            Select::make('created_by_user_id')
                ->label(__('admin.fields.created_by'))
                ->relationship('creator', 'email')
                ->searchable()
                ->preload(),
            Select::make('winner_user_id')
                ->label(__('admin.fields.winner'))
                ->relationship('winner', 'email')
                ->searchable()
                ->preload(),
            DateTimePicker::make('started_at')
                ->label(__('admin.fields.started_at')),
            DateTimePicker::make('finished_at')
                ->label(__('admin.fields.finished_at')),
            DateTimePicker::make('last_activity_at')
                ->label(__('admin.fields.last_activity_at')),
            KeyValue::make('settings')
                ->label(__('admin.fields.settings')),
            KeyValue::make('result_summary')
                ->label(__('admin.fields.result_summary')),
            KeyValue::make('metadata')
                ->label(__('admin.fields.metadata')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('uuid')
                    ->label(__('admin.fields.uuid'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('game.name')
                    ->label(__('admin.fields.game'))
                    ->sortable(),
                TextColumn::make('mode.name')
                    ->label(__('admin.fields.game_mode')),
                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("admin.status.sessions.{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        GameSession::STATUS_ACTIVE => 'success',
                        GameSession::STATUS_WAITING, GameSession::STATUS_PENDING => 'warning',
                        GameSession::STATUS_FINISHED => 'info',
                        GameSession::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('participants_count')
                    ->label(__('admin.fields.participants'))
                    ->counts('participants')
                    ->numeric(),
                TextColumn::make('last_activity_at')
                    ->label(__('admin.fields.last_activity_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('admin.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('game_id')
                    ->label(__('admin.fields.game'))
                    ->relationship('game', 'name')
                    ->searchable()
                    ->preload(),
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
            'index' => ManageGameSessions::route('/'),
        ];
    }

    private static function statusOptions(): array
    {
        return collect(GameSession::STATUSES)
            ->mapWithKeys(fn (string $status): array => [$status => __("admin.status.sessions.{$status}")])
            ->all();
    }
}
