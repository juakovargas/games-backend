<?php

namespace App\Filament\Resources\DiceRolls;

use App\Filament\Resources\DiceRolls\Pages\ManageDiceRolls;
use App\Models\DiceRoll;
use App\Models\Game;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DiceRollResource extends Resource
{
    protected static ?string $model = DiceRoll::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCubeTransparent;

    protected static ?int $navigationSort = 60;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.games');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.dice_rolls.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.dice_rolls.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.dice_rolls.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('game_id')
                ->label(__('admin.fields.game'))
                ->relationship('game', 'name')
                ->searchable()
                ->preload(),
            Select::make('game_session_id')
                ->label(__('admin.fields.session'))
                ->relationship('session', 'uuid')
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
            TextInput::make('roll_uuid')
                ->label(__('admin.fields.roll_uuid'))
                ->maxLength(36),
            TextInput::make('dice_count')
                ->label(__('admin.fields.dice_count'))
                ->numeric()
                ->default(5)
                ->required(),
            TextInput::make('dice_sides')
                ->label(__('admin.fields.dice_sides'))
                ->numeric()
                ->default(6)
                ->required(),
            TextInput::make('dice_type')
                ->label(__('admin.fields.dice_type'))
                ->default('poker')
                ->required()
                ->maxLength(80),
            TextInput::make('game_mode_code')
                ->label(__('admin.fields.game_mode_code'))
                ->maxLength(80),
            TextInput::make('dice_profile_code')
                ->label(__('admin.fields.dice_profile_code'))
                ->maxLength(80),
            TextInput::make('roll_context')
                ->label(__('admin.fields.roll_context'))
                ->maxLength(80),
            Textarea::make('result')
                ->label(__('admin.fields.result'))
                ->required()
                ->rules(['json'])
                ->formatStateUsing(fn (mixed $state): ?string => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT) : $state)
                ->dehydrateStateUsing(fn (?string $state): array => json_decode($state ?: '[]', true) ?: []),
            Textarea::make('interpreted_results')
                ->label(__('admin.fields.interpreted_results'))
                ->rules(['nullable', 'json'])
                ->formatStateUsing(fn (mixed $state): ?string => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT) : $state)
                ->dehydrateStateUsing(fn (?string $state): ?array => filled($state) ? (json_decode($state, true) ?: []) : null),
            TextInput::make('normalized_result')
                ->label(__('admin.fields.normalized_result'))
                ->maxLength(255),
            Select::make('combination_name')
                ->label(__('admin.fields.combination_name'))
                ->options(self::combinationOptions())
                ->searchable(),
            TextInput::make('roll_index')
                ->label(__('admin.fields.roll_index'))
                ->numeric(),
            TextInput::make('turn_index')
                ->label(__('admin.fields.turn_index'))
                ->numeric(),
            TextInput::make('round_index')
                ->label(__('admin.fields.round_index'))
                ->numeric(),
            Toggle::make('is_free_roll')
                ->label(__('admin.fields.is_free_roll')),
            TextInput::make('client_seed')
                ->label(__('admin.fields.client_seed'))
                ->maxLength(255),
            TextInput::make('server_hash')
                ->label(__('admin.fields.server_hash'))
                ->maxLength(255),
            DateTimePicker::make('rolled_at')
                ->label(__('admin.fields.rolled_at'))
                ->required(),
            KeyValue::make('metadata')
                ->label(__('admin.fields.metadata')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('roll_uuid')
                    ->label(__('admin.fields.roll_uuid'))
                    ->copyable()
                    ->searchable(),
                TextColumn::make('session.uuid')
                    ->label(__('admin.fields.session'))
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('game_mode_code')
                    ->label(__('admin.fields.game_mode_code'))
                    ->badge()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('user.email')
                    ->label(__('admin.fields.email'))
                    ->searchable(),
                TextColumn::make('dice_type')
                    ->label(__('admin.fields.dice_type'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('dice_profile_code')
                    ->label(__('admin.fields.dice_profile_code'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('normalized_result')
                    ->label(__('admin.fields.normalized_result'))
                    ->searchable(),
                TextColumn::make('dice_sides')
                    ->label(__('admin.fields.dice_sides'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('combination_name')
                    ->label(__('admin.fields.combination_name'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state ? __("admin.combinations.{$state}") : __('admin.common.empty'))
                    ->sortable(),
                TextColumn::make('roll_index')
                    ->label(__('admin.fields.roll_index'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('roll_context')
                    ->label(__('admin.fields.roll_context'))
                    ->badge()
                    ->toggleable(),
                TextColumn::make('rolled_at')
                    ->label(__('admin.fields.rolled_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('game_id')
                    ->label(__('admin.fields.game'))
                    ->options(fn (): array => Game::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null)
                        ? $query->where(fn ($rollQuery) => $rollQuery
                            ->where('game_id', $data['value'])
                            ->orWhereHas('session', fn ($sessionQuery) => $sessionQuery->where('game_id', $data['value'])))
                        : $query),
                SelectFilter::make('combination_name')
                    ->label(__('admin.fields.combination_name'))
                    ->options(self::combinationOptions()),
                SelectFilter::make('game_mode_code')
                    ->label(__('admin.fields.game_mode_code'))
                    ->options(fn (): array => DiceRoll::query()
                        ->whereNotNull('game_mode_code')
                        ->orderBy('game_mode_code')
                        ->pluck('game_mode_code', 'game_mode_code')
                        ->all()),
                SelectFilter::make('dice_type')
                    ->label(__('admin.fields.dice_type'))
                    ->options(fn (): array => DiceRoll::query()
                        ->whereNotNull('dice_type')
                        ->orderBy('dice_type')
                        ->pluck('dice_type', 'dice_type')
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
            'index' => ManageDiceRolls::route('/'),
        ];
    }

    private static function combinationOptions(): array
    {
        return collect([
            'high_card',
            'pair',
            'two_pair',
            'three_of_a_kind',
            'full_house',
            'four_of_a_kind',
            'five_of_a_kind',
            'straight',
            'unknown',
        ])->mapWithKeys(fn (string $combination): array => [
            $combination => __("admin.combinations.{$combination}"),
        ])->all();
    }
}
