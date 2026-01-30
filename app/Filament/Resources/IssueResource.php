<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IssueResource\Pages;
use App\Models\Issue;
use App\Models\User;
use App\Enums\IssueStatus;
use App\Enums\UserRole;
use App\Enums\ImageType;
use App\Exports\IssuesExport;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class IssueResource extends Resource
{
    protected static ?string $model = Issue::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationLabel = 'Issues';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        // STANDARD AUTH PATTERN IN CLOSURES:
        // - Single use: auth()->user()?->method() ?? default_value
        // - Multiple uses: assign to $user variable with null check
        // - Always use null-safe operator (?->) for method calls
        // - Always provide default value with null coalescing (?? false)

        return $form
            ->schema([
                Section::make('Issue Information')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('estate')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('e.g., Klang, Seremban'),

                                Forms\Components\DatePicker::make('issue_date')
                                    ->required()
                                    ->default(now())
                                    ->native(false),

                                Forms\Components\TextInput::make('type_of_issue')
                                    ->label('Type of Issue')
                                    ->maxLength(255)
                                    ->placeholder('e.g., Water leak, Broken window')
                                    ->columnSpanFull(),

                                Forms\Components\Select::make('status')
                                    ->options(IssueStatus::class)
                                    ->required()
                                    ->default(IssueStatus::PENDING)
                                    ->native(false)
                                    ->disabled(fn ($record) => (auth()->user()?->isMechanic() ?? false) && $record === null),

                                Forms\Components\Select::make('assigned_mechanic_id')
                                    ->label('Assign Mechanic')
                                    ->options(
                                        User::where('role', UserRole::MECHANIC)
                                            ->pluck('name', 'id')
                                    )
                                    ->searchable()
                                    ->nullable()
                                    ->native(false)
                                    ->disabled(fn () => auth()->user()?->isMechanic() ?? false),
                            ]),
                    ]),

                Section::make('Progress Tracking')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('task_complete_current')
                                    ->label('Tasks Completed')
                                    ->required()
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        $total = $get('task_complete_total') ?? 1;
                                        if ($state >= $total) {
                                            $set('status', IssueStatus::COMPLETED->value);
                                        }
                                    }),

                                Forms\Components\TextInput::make('task_complete_total')
                                    ->label('Total Tasks')
                                    ->required()
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1),
                            ]),

                        Forms\Components\Placeholder::make('progress')
                            ->label('Progress')
                            ->content(function ($get) {
                                $current = $get('task_complete_current') ?? 0;
                                $total = $get('task_complete_total') ?? 1;
                                $percentage = $total > 0 ? round(($current / $total) * 100, 2) : 0;
                                return "{$current}/{$total} ({$percentage}%)";
                            }),
                    ]),

                Section::make('Problem Images')
                    ->schema([
                        Forms\Components\Placeholder::make('problem_images_info')
                            ->label('Current Problem Images')
                            ->content(function ($record) {
                                if (!$record) return 'No images uploaded yet';
                                // Use cached count to avoid extra query
                                $count = $record->problem_images_count ?? $record->problemImages()->count();
                                return $count > 0 ? "{$count} image(s) uploaded" : 'No images uploaded yet';
                            })
                            ->visible(fn ($record) => $record !== null),

                        FileUpload::make('problem_images')
                            ->label('Upload Problem Images')
                            ->image()
                            ->multiple()
                            ->maxFiles(20)
                            ->maxSize(10240)
                            ->directory('issues')
                            ->visibility('public')
                            ->imageEditor()
                            ->imagePreviewHeight('200')
                            ->panelLayout('grid')
                            ->panelAspectRatio('1:1')
                            ->removeUploadedFileButtonPosition('top-right')
                            ->uploadButtonPosition('left')
                            ->uploadProgressIndicatorPosition('right')
                            ->downloadable()
                            ->openable()
                            ->reorderable()
                            ->helperText(function ($record) {
                                if (!$record) {
                                    return 'Upload multiple images showing the problem (up to 20 images, max 10MB each). Click any image to view full size.';
                                }
                                // Use cached count to avoid extra query
                                $count = $record->problem_images_count ?? $record->problemImages()->count();
                                return "Current: {$count} image(s). You can upload up to 20 images total (max 10MB each). Click any image to view full size.";
                            })
                            ->disabled(fn ($record) => (auth()->user()?->isMechanic() ?? false) && $record !== null)
                            ->hiddenOn('view')
                            ->columnSpanFull(),
                    ])
                    ->description(fn ($record, $operation) =>
                        $operation === 'create'
                            ? 'Upload clear photos of the issue from different angles'
                            : ((auth()->user()?->isMechanic() ?? false) ? 'Problem images (view only)' : 'Add or remove problem images')
                    )
                    ->collapsible(),

                Section::make('Completion Images')
                    ->schema([
                        Forms\Components\Placeholder::make('completion_guide')
                            ->label('Completion Guide')
                            ->content(function ($record) {
                                if (!$record) return '';
                                // Use cached counts to avoid extra queries
                                $problemCount = $record->problem_images_count ?? $record->problemImages()->count();
                                $completedCount = $record->completed_images_count ?? $record->completedImages()->count();
                                return "Problem images: {$problemCount} | Completed images: {$completedCount}\n" .
                                       "Tip: Upload the same number of completion images as problem images to show before/after comparison.";
                            })
                            ->visible(fn ($record) => $record !== null),

                        FileUpload::make('completed_images')
                            ->label('Upload Completed Work Images')
                            ->image()
                            ->multiple()
                            ->maxFiles(20)
                            ->maxSize(10240)
                            ->directory('issues')
                            ->visibility('public')
                            ->imageEditor()
                            ->imagePreviewHeight('200')
                            ->panelLayout('grid')
                            ->panelAspectRatio('1:1')
                            ->removeUploadedFileButtonPosition('top-right')
                            ->uploadButtonPosition('left')
                            ->uploadProgressIndicatorPosition('right')
                            ->downloadable()
                            ->openable()
                            ->reorderable()
                            ->helperText(function ($record) {
                                if (!$record) return '';
                                // Use cached counts to avoid extra queries
                                $problemCount = $record->problem_images_count ?? $record->problemImages()->count();
                                $completedCount = $record->completed_images_count ?? $record->completedImages()->count();
                                return "Upload images showing the completed work (up to 20 images, max 10MB each). Click any image to view full size.\n" .
                                       "Recommended: Upload {$problemCount} image(s) to match the problem images for comparison.";
                            })
                            ->visible(fn ($record) => $record !== null && $record->status !== IssueStatus::PENDING)
                            ->disabled(fn ($record) => (auth()->user()?->isOperator() ?? false) && $record !== null)
                            ->hiddenOn('view')
                            ->columnSpanFull(),
                    ])
                    ->description(fn () =>
                        (auth()->user()?->isMechanic() ?? false)
                            ? 'Upload photos showing the completed repair work. Try to take photos from the same angles as the problem images.'
                            : 'Completion images uploaded by mechanic (view only)'
                    )
                    ->visible(fn ($record) => $record !== null && $record->status !== IssueStatus::PENDING)
                    ->collapsible()
                    ->collapsed(fn ($record) => $record && ($record->completed_images_count ?? $record->completedImages()->count()) === 0),

                Section::make('Additional Notes')
                    ->schema([
                        Forms\Components\RichEditor::make('notes')
                            ->label('Notes')
                            ->columnSpanFull()
                            ->maxLength(65535)
                            ->toolbarButtons([
                                'bold',
                                'bulletList',
                                'italic',
                                'orderedList',
                                'redo',
                                'undo',
                            ]),
                    ])
                    ->collapsible()
                    ->collapsed(),

                Forms\Components\Hidden::make('created_by_id')
                    ->default(auth()->id()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                // STANDARD AUTH PATTERN: Assign to variable when using multiple times
                // Use null-safe operator (?->) for method calls
                $user = auth()->user();

                // Eager load relationships to avoid N+1 queries
                $query->with(['assignedMechanic:id,name', 'createdBy:id,name'])
                      ->withCount(['problemImages', 'completedImages']);

                // Role-based filtering for security
                if ($user?->isMechanic()) {
                    $query->where('assigned_mechanic_id', $user->id);
                } elseif ($user?->isOperator()) {
                    $query->where('created_by_id', $user->id);
                }
                // Admin users can see all issues (no additional filtering)
            })
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('estate')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold),

                Tables\Columns\TextColumn::make('issue_date')
                    ->label('Date')
                    ->date('d M Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('type_of_issue')
                    ->label('Issue Type')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 30) {
                            return null;
                        }
                        return $state;
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('task_progress')
                    ->label('Progress')
                    ->getStateUsing(fn ($record) => "{$record->task_complete_current}/{$record->task_complete_total}")
                    ->badge()
                    ->color(function ($record) {
                        $percentage = $record->progress_percentage;
                        if ($percentage >= 100) return 'success';
                        if ($percentage >= 50) return 'warning';
                        return 'danger';
                    }),

                Tables\Columns\TextColumn::make('progress_percentage')
                    ->label('%')
                    ->suffix('%')
                    ->sortable(),

                Tables\Columns\TextColumn::make('assignedMechanic.name')
                    ->label('Assigned To')
                    ->default('Not Assigned')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('createdBy.name')
                    ->label('Created By')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('has_problem_images')
                    ->label('Before Photos')
                    ->boolean()
                    ->getStateUsing(fn ($record) => ($record->problem_images_count ?? 0) > 0)
                    ->trueIcon('heroicon-o-photo')
                    ->falseIcon('heroicon-o-x-mark')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn ($record) => ($record->problem_images_count ?? 0) . ' problem image(s)'),

                Tables\Columns\IconColumn::make('has_completed_images')
                    ->label('After Photos')
                    ->boolean()
                    ->getStateUsing(fn ($record) => ($record->completed_images_count ?? 0) > 0)
                    ->trueIcon('heroicon-o-photo')
                    ->falseIcon('heroicon-o-x-mark')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn ($record) => ($record->completed_images_count ?? 0) . ' completion image(s)'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('issue_date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(IssueStatus::class)
                    ->multiple()
                    ->label('Status'),

                SelectFilter::make('estate')
                    ->options(function () {
                        // Cache estate options for 1 hour to avoid repeated queries
                        return Cache::remember('issue_estates', 3600, function () {
                            return Issue::query()
                                ->distinct()
                                ->orderBy('estate')
                                ->pluck('estate', 'estate')
                                ->toArray();
                        });
                    })
                    ->multiple()
                    ->searchable()
                    ->label('Estate'),

                SelectFilter::make('assigned_mechanic_id')
                    ->relationship('assignedMechanic', 'name')
                    ->multiple()
                    ->searchable()
                    ->label('Assigned Mechanic')
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false),

                Filter::make('issue_date')
                    ->form([
                        Forms\Components\DatePicker::make('date_from')
                            ->label('From Date'),
                        Forms\Components\DatePicker::make('date_to')
                            ->label('To Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('issue_date', '>=', $date),
                            )
                            ->when(
                                $data['date_to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('issue_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['date_from'] ?? null) {
                            $indicators[] = 'From: ' . \Carbon\Carbon::parse($data['date_from'])->toFormattedDateString();
                        }
                        if ($data['date_to'] ?? null) {
                            $indicators[] = 'To: ' . \Carbon\Carbon::parse($data['date_to'])->toFormattedDateString();
                        }
                        return $indicators;
                    }),

                Tables\Filters\TrashedFilter::make()
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false),
                Tables\Actions\RestoreAction::make()
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    BulkAction::make('export')
                        ->label('Export Selected')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->action(function (Collection $records) {
                            try {
                                if ($records->isEmpty()) {
                                    \Filament\Notifications\Notification::make()
                                        ->warning()
                                        ->title('No Records Selected')
                                        ->body('Please select at least one record to export.')
                                        ->send();
                                    return null;
                                }

                                return Excel::download(
                                    new IssuesExport(['ids' => $records->pluck('id')->toArray()]),
                                    'issues_selected_' . now()->format('Y-m-d_His') . '.xlsx'
                                );
                            } catch (\Exception $e) {
                                Log::error('Export selected issues error: ' . $e->getMessage());
                                \Filament\Notifications\Notification::make()
                                    ->danger()
                                    ->title('Export Failed')
                                    ->body('An error occurred while exporting. Please try again.')
                                    ->send();
                                return null;
                            }
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => auth()->user()?->isAdmin() ?? false),

                    Tables\Actions\RestoreBulkAction::make()
                        ->visible(fn () => auth()->user()?->isAdmin() ?? false),

                    Tables\Actions\ForceDeleteBulkAction::make()
                        ->visible(fn () => auth()->user()?->isAdmin() ?? false),
                ]),
            ])
            ->headerActions([
                Action::make('export_all')
                    ->label('Export All')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Export All Issues')
                    ->modalDescription('Are you sure you want to export all visible issues? This may take a moment for large datasets.')
                    ->modalSubmitActionLabel('Export')
                    ->action(function () {
                        try {
                            // Pass empty filters array - role filtering will be applied in IssuesExport
                            return Excel::download(
                                new IssuesExport([]),
                                'issues_export_' . now()->format('Y-m-d_His') . '.xlsx'
                            );
                        } catch (\Exception $e) {
                            Log::error('Export all issues error: ' . $e->getMessage());
                            \Filament\Notifications\Notification::make()
                                ->danger()
                                ->title('Export Failed')
                                ->body('An error occurred while exporting. Please try again or contact support if the issue persists.')
                                ->send();
                            return null;
                        }
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIssues::route('/'),
            'create' => Pages\CreateIssue::route('/create'),
            'view' => Pages\ViewIssue::route('/{record}'),
            'edit' => Pages\EditIssue::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        // STANDARD AUTH PATTERN: Assign to variable, check for null explicitly
        $user = auth()->user();

        if (!$user) {
            return '0';
        }

        // After null check, safe to access $user properties
        // Cache badge count per user for 5 minutes to reduce query load
        $cacheKey = 'issue_badge_count_' . $user->id;

        return (string) Cache::remember($cacheKey, 300, function () use ($user) {
            $query = static::getModel()::query();

            if ($user->isMechanic()) {
                $query->where('assigned_mechanic_id', $user->id);
            } elseif ($user->isOperator()) {
                $query->where('created_by_id', $user->id);
            }

            return $query->where('status', IssueStatus::PENDING)->count();
        });
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
