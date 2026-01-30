<?php

namespace App\Filament\Resources\IssueResource\Pages;

use App\Filament\Resources\IssueResource;
use App\Enums\ImageType;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Cache;

class CreateIssue extends CreateRecord
{
    protected static string $resource = IssueResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Store images temporarily before removing them
        $this->problemImages = $data['problem_images'] ?? [];
        $this->completedImages = $data['completed_images'] ?? [];

        // Remove image fields from main data as they'll be handled separately
        unset($data['problem_images']);
        unset($data['completed_images']);

        return $data;
    }

    protected function afterCreate(): void
    {
        // Handle problem images
        if (!empty($this->problemImages) && is_array($this->problemImages)) {
            foreach ($this->problemImages as $index => $imagePath) {
                if ($imagePath) {
                    $this->record->images()->create([
                        'image_path' => $imagePath,
                        'image_type' => ImageType::PROBLEM,
                        'upload_order' => $index + 1,
                    ]);
                }
            }
        }

        // Handle completed images
        if (!empty($this->completedImages) && is_array($this->completedImages)) {
            foreach ($this->completedImages as $index => $imagePath) {
                if ($imagePath) {
                    $this->record->images()->create([
                        'image_path' => $imagePath,
                        'image_type' => ImageType::COMPLETED,
                        'upload_order' => $index + 1,
                    ]);
                }
            }
        }

        // Note: Cache clearing is handled automatically by IssueObserver
    }

    protected array $problemImages = [];
    protected array $completedImages = [];
}
