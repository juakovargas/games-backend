<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentlyActiveUsers extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.recently_active_users'))
            ->query(fn (): Builder => User::query()
                ->with(['playerProfile', 'currentGame', 'currentSession'])
                ->whereNotNull('last_seen_at')
                ->latest('last_seen_at'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(__('admin.fields.email'))
                    ->searchable(),
                TextColumn::make('playerProfile.display_name')
                    ->label(__('admin.fields.display_name')),
                TextColumn::make('currentGame.name')
                    ->label(__('admin.fields.current_game')),
                TextColumn::make('currentSession.uuid')
                    ->label(__('admin.fields.current_session'))
                    ->copyable(),
                TextColumn::make('last_seen_at')
                    ->label(__('admin.fields.last_seen_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('minutes_since_last_seen')
                    ->label(__('admin.fields.minutes_since_last_seen'))
                    ->state(fn (User $record): ?int => $record->last_seen_at?->diffInMinutes(now()))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('last_seen_at', $direction === 'asc' ? 'desc' : 'asc')),
                IconColumn::make('is_blocked')
                    ->label(__('admin.fields.is_blocked'))
                    ->boolean(),
            ])
            ->filters([
                Filter::make('online')
                    ->label(__('admin.filters.online_last_5_minutes'))
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->where('last_seen_at', '>=', now()->subMinutes(5))),
                Filter::make('active_today')
                    ->label(__('admin.filters.active_today'))
                    ->query(fn (Builder $query): Builder => $query->whereDate('last_seen_at', today())),
                TernaryFilter::make('is_blocked')
                    ->label(__('admin.filters.blocked_users')),
            ])
            ->headerActions([
            ])
            ->recordActions([
            ])
            ->toolbarActions([]);
    }
}
