<?php

namespace App\Filament\Widgets;

use App\Models\Issue;
use App\Enums\IssueStatus;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        // STANDARD AUTH PATTERN: Assign to variable with null check
        $user = auth()->user();

        // Return empty stats if no user authenticated
        if (!$user) {
            return [
                Stat::make('Total Issues', 0)->color('primary'),
                Stat::make('Pending', 0)->color('warning'),
                Stat::make('In Progress', 0)->color('info'),
                Stat::make('Completed', 0)->color('success'),
            ];
        }

        // Single optimized query with conditional counting
        $stats = Issue::query()
            ->when($user->isMechanic(), fn($q) => $q->where('assigned_mechanic_id', $user->id))
            ->when($user->isOperator(), fn($q) => $q->where('created_by_id', $user->id))
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed
            ', [IssueStatus::PENDING->value, IssueStatus::IN_PROGRESS->value, IssueStatus::COMPLETED->value])
            ->first();

        return [
            Stat::make('Total Issues', $stats->total ?? 0)
                ->description('All issues')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('primary'),

            Stat::make('Pending', $stats->pending ?? 0)
                ->description('Waiting')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('In Progress', $stats->in_progress ?? 0)
                ->description('Working on')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('info'),

            Stat::make('Completed', $stats->completed ?? 0)
                ->description('Finished')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
        ];
    }
}
