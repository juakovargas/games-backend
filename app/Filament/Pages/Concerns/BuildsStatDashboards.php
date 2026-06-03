<?php

namespace App\Filament\Pages\Concerns;

use App\Models\GameSession;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

trait BuildsStatDashboards
{
    public function periodOptions(): array
    {
        return [
            'today' => __('admin.stats.period_today'),
            '7' => __('admin.stats.period_7_days'),
            '14' => __('admin.stats.period_14_days'),
            '30' => __('admin.stats.period_30_days'),
            'all' => __('admin.stats.period_all'),
        ];
    }

    protected function periodStart(): ?Carbon
    {
        return match ($this->periodDays) {
            'today' => today(),
            'all' => null,
            default => today()->subDays(max(0, ((int) $this->periodDays) - 1))->startOfDay(),
        };
    }

    protected function applyPeriod($query, string $column)
    {
        $start = $this->periodStart();

        if ($start) {
            $query->where($column, '>=', $start);
        }

        return $query;
    }

    protected function shouldIncludeDemoData(): bool
    {
        return property_exists($this, 'includeDemoData') && (bool) $this->includeDemoData;
    }

    protected function applyDemoFilter($query, string $metadataColumn = 'metadata')
    {
        if ($this->shouldIncludeDemoData()) {
            return $query;
        }

        return $query->where(function ($query) use ($metadataColumn): void {
            $query
                ->whereNull($metadataColumn)
                ->orWhereNull("{$metadataColumn}->is_demo")
                ->orWhere("{$metadataColumn}->is_demo", false);
        });
    }

    protected function applyDiceGameFilter($query, ?string $gameId)
    {
        if (blank($gameId)) {
            return $query;
        }

        return $query->where(function ($query) use ($gameId): void {
            if ($this->diceRollsHaveGameId()) {
                $query->where('game_id', $gameId);
            }

            $query->orWhereHas('session', fn ($sessionQuery) => $sessionQuery->where('game_id', $gameId));
        });
    }

    protected function diceRollsHaveGameId(): bool
    {
        return Schema::hasColumn('dice_rolls', 'game_id');
    }

    protected function dailyCounts($query, string $column): Collection
    {
        $rows = $this->applyPeriod(clone $query, $column)
            ->selectRaw("DATE({$column}) as period_date, COUNT(*) as total")
            ->groupBy('period_date')
            ->orderBy('period_date')
            ->get()
            ->mapWithKeys(fn ($row): array => [(string) $row->period_date => (int) $row->total]);

        if ($this->periodDays === 'all') {
            return $rows
                ->map(fn (int $total, string $date): array => [
                    'label' => $date,
                    'value' => $total,
                ])
                ->values();
        }

        $start = $this->periodStart() ?? today();
        $end = today();

        return collect(CarbonPeriod::create($start, $end))
            ->map(function (Carbon $date) use ($rows): array {
                $key = $date->toDateString();

                return [
                    'label' => $date->format('Y-m-d'),
                    'value' => (int) ($rows[$key] ?? 0),
                ];
            })
            ->values();
    }

    protected function kpi(string $label, mixed $value, string $description, string $tone, Heroicon $icon, ?string $trend = null): array
    {
        return compact('label', 'value', 'description', 'tone', 'icon', 'trend');
    }

    protected function lineChart(string $label, Collection $rows, string $color = '#0ea5e9'): array
    {
        return [
            'labels' => $rows->pluck('label')->values()->all(),
            'datasets' => [[
                'label' => $label,
                'data' => $rows->pluck('value')->map(fn ($value): int => (int) $value)->values()->all(),
                'borderColor' => $color,
                'backgroundColor' => $this->hexToRgba($color, 0.16),
                'fill' => true,
                'tension' => 0.35,
            ]],
        ];
    }

    protected function barChart(string $label, Collection $rows, string $color = '#f59e0b'): array
    {
        return [
            'labels' => $rows->pluck('label')->values()->all(),
            'datasets' => [[
                'label' => $label,
                'data' => $rows->pluck('value')->map(fn ($value): int => (int) $value)->values()->all(),
                'borderColor' => $color,
                'backgroundColor' => $this->hexToRgba($color, 0.72),
                'borderRadius' => 6,
            ]],
        ];
    }

    protected function doughnutChart(Collection $rows): array
    {
        $colors = ['#0ea5e9', '#22c55e', '#f59e0b', '#ef4444', '#8b5cf6', '#14b8a6', '#64748b', '#ec4899'];

        return [
            'labels' => $rows->pluck('label')->values()->all(),
            'datasets' => [[
                'data' => $rows->pluck('value')->map(fn ($value): int => (int) $value)->values()->all(),
                'backgroundColor' => array_slice($colors, 0, max(1, $rows->count())),
                'borderWidth' => 0,
            ]],
        ];
    }

    protected function multiLineChart(Collection $labels, array $datasets): array
    {
        $colors = ['#0ea5e9', '#22c55e', '#f59e0b', '#ef4444', '#8b5cf6', '#14b8a6'];

        return [
            'labels' => $labels->values()->all(),
            'datasets' => collect($datasets)
                ->values()
                ->map(function (array $dataset, int $index) use ($colors): array {
                    $color = $colors[$index % count($colors)];

                    return [
                        'label' => $dataset['label'],
                        'data' => $dataset['data'],
                        'borderColor' => $color,
                        'backgroundColor' => $this->hexToRgba($color, 0.08),
                        'fill' => false,
                        'tension' => 0.35,
                    ];
                })
                ->all(),
        ];
    }

    public function statusBadgeColor(?string $status): string
    {
        return match ($status) {
            GameSession::STATUS_ACTIVE => 'success',
            GameSession::STATUS_WAITING, GameSession::STATUS_PENDING, GameSession::STATUS_PAUSED => 'warning',
            GameSession::STATUS_FINISHED => 'info',
            GameSession::STATUS_CANCELLED => 'danger',
            default => 'gray',
        };
    }

    public function formatDateTime(mixed $value): string
    {
        if (blank($value)) {
            return __('admin.common.empty');
        }

        return $value instanceof Carbon
            ? $value->format('d/m/Y H:i')
            : Carbon::parse($value)->format('d/m/Y H:i');
    }

    public function formatDiceResults(mixed $value): string
    {
        $results = is_string($value) ? json_decode($value, true) : $value;

        if (! is_array($results) || $results === []) {
            return __('admin.common.empty');
        }

        return '[' . collect($results)->map(fn ($item): string => (string) $item)->implode(', ') . ']';
    }

    protected function percent(int|float $part, int|float $total): string
    {
        if ($total <= 0) {
            return '0.0%';
        }

        return number_format(($part / $total) * 100, 1) . '%';
    }

    protected function formatDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return __('admin.common.empty');
        }

        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    private function hexToRgba(string $hex, float $alpha): string
    {
        $hex = ltrim($hex, '#');

        return sprintf(
            'rgba(%d, %d, %d, %.2f)',
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
            $alpha,
        );
    }
}
