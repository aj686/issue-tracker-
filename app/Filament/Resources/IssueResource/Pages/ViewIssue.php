<?php

namespace App\Filament\Resources\IssueResource\Pages;

use App\Filament\Resources\IssueResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\Facades\Storage;

class ViewIssue extends ViewRecord
{
    protected static string $resource = IssueResource::class;

    protected function resolveRecord($key): \Illuminate\Database\Eloquent\Model
    {
        // Eager load relationships and counts for better performance
        return static::getResource()::resolveRecordRouteBinding($key)
            ->loadCount(['problemImages', 'completedImages']);
    }

    protected function getHeaderActions(): array
    {
        // Cache the counts to avoid repeated queries
        $problemImagesCount = $this->record->problem_images_count ?? 0;
        $completedImagesCount = $this->record->completed_images_count ?? 0;

        return [
            Actions\Action::make('view_problem_images')
                ->label('View Before Photos')
                ->icon('heroicon-o-photo')
                ->color('warning')
                ->badge(fn () => $problemImagesCount)
                ->visible(fn () => $problemImagesCount > 0)
                ->modalHeading('Problem Images (Before)')
                ->modalContent(function () {
                    $images = $this->record->problemImages()->orderBy('upload_order')->get();
                    return view('filament.modals.image-gallery', ['images' => $images]);
                })
                ->modalWidth(MaxWidth::SevenExtraLarge)
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),

            Actions\Action::make('view_completed_images')
                ->label('View After Photos')
                ->icon('heroicon-o-photo')
                ->color('success')
                ->badge(fn () => $completedImagesCount)
                ->visible(fn () => $completedImagesCount > 0)
                ->modalHeading('Completion Images (After)')
                ->modalContent(function () {
                    $images = $this->record->completedImages()->orderBy('upload_order')->get();
                    return view('filament.modals.image-gallery', ['images' => $images]);
                })
                ->modalWidth(MaxWidth::SevenExtraLarge)
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),

            Actions\EditAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Don't load images in form for better performance
        // Images are viewed via buttons instead
        return $data;
    }
}
