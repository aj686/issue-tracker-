<?php

namespace App\Filament\Widgets;

use App\Models\Issue;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestIssues extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $pollingInterval = '30s';

    public function table(Table $table): Table
    {
        // STANDARD AUTH PATTERN: Assign to variable with null check
        $user = auth()->user();

        // Return empty table if no user authenticated
        if (!$user) {
            return $table
                ->query(Issue::query()->whereRaw('1 = 0'))
                ->columns([]);
        }

        return $table
            ->query(
                Issue::query()
                    // Eager load relationships to avoid N+1 queries
                    ->with(['assignedMechanic:id,name', 'createdBy:id,name'])
                    ->withCount(['problemImages', 'completedImages'])
                    // Role-based filtering for security
                    ->when($user->isMechanic(), fn($q) => $q->where('assigned_mechanic_id', $user->id))
                    ->when($user->isOperator(), fn($q) => $q->where('created_by_id', $user->id))
                    ->latest()
                    ->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('estate')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('type_of_issue')
                    ->label('Issue Type')
                    ->searchable()
                    ->limit(30),

                // FIXED: Use TextColumn with badge() instead of deprecated BadgeColumn
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('assignedMechanic.name')
                    ->label('Assigned To')
                    ->default('Not Assigned'),

                Tables\Columns\TextColumn::make('issue_date')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    protected function getTableHeading(): string
    {
        return 'Latest Issues';
    }
}
