<?php

namespace App\Filament\Widgets;

use App\Enums\EventStatus;
use App\Models\Event;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EventProcessingStats extends StatsOverviewWidget
{
    protected ?string $heading = 'Event Processing Today';

    protected function getColumns(): int
    {
        return 2;
    }

    protected function getStats(): array
    {
        $today = now()->startOfDay();
        $todayQuery = Event::query()->where('received_at', '>=', $today);
        $totalToday = (clone $todayQuery)->count();
        $completedToday = (clone $todayQuery)->where('status', EventStatus::Completed)->count();
        $failedToday = (clone $todayQuery)->where('status', EventStatus::Failed)->count();
        $processingToday = (clone $todayQuery)->where('status', EventStatus::Processing)->count();
        $enrichedToday = (clone $todayQuery)->where('status', EventStatus::Enriched)->count();
        $failureRate = $totalToday > 0 ? round(($failedToday / $totalToday) * 100, 2) : 0.0;

        return [
            Stat::make('Processed Today', (string) $totalToday)
                ->description("completed: {$completedToday} | failed: {$failedToday} | processing: {$processingToday} | enriched: {$enrichedToday}"),
            Stat::make('Failure Rate', "{$failureRate}%")
                ->description('Failed / total received today'),
        ];
    }
}
