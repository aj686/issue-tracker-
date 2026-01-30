<?php

namespace App\Filament\Resources\IssueResource\Pages;

use App\Filament\Resources\IssueResource;
use App\Enums\ImageType;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class EditIssue extends EditRecord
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
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load existing images into the form
        $data['problem_images'] = $this->record->problemImages()
            ->orderBy('upload_order')
            ->pluck('image_path')
            ->toArray();

        $data['completed_images'] = $this->record->completedImages()
            ->orderBy('upload_order')
            ->pluck('image_path')
            ->toArray();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Store images temporarily before removing them
        $this->problemImages = $data['problem_images'] ?? [];
        $this->completedImages = $data['completed_images'] ?? [];

        // Remove image fields from main data as they'll be handled separately
        unset($data['problem_images']);
        unset($data['completed_images']);

        return $data;
    }

    protected function afterSave(): void
    {
        // Handle problem images
        $this->handleImages($this->problemImages, ImageType::PROBLEM);

        // Handle completed images
        $this->handleImages($this->completedImages, ImageType::COMPLETED);

        // Note: Cache clearing is handled automatically by IssueObserver
    }

    protected array $problemImages = [];
    protected array $completedImages = [];

    protected function handleImages(array $newImages, ImageType $imageType): void
    {
        // Get existing images of this type in a single query
        $existingImages = $this->record->images()
            ->where('image_type', $imageType)
            ->get();

        // Create lookup array for fast access
        $existingImagesByPath = $existingImages->keyBy('image_path');
        $existingPaths = $existingImages->pluck('image_path')->toArray();
        $newPaths = array_filter($newImages);

        // Delete removed images
        $imagesToDelete = array_diff($existingPaths, $newPaths);
        foreach ($imagesToDelete as $pathToDelete) {
            $image = $existingImagesByPath[$pathToDelete] ?? null;
            if ($image) {
                // Delete from storage
                if (Storage::disk('public')->exists($pathToDelete)) {
                    Storage::disk('public')->delete($pathToDelete);
                }
                // Delete from database
                $image->delete();
            }
        }

        // Add new images
        $imagesToAdd = array_diff($newPaths, $existingPaths);
        if (!empty($imagesToAdd)) {
            // Get max order once before the loop
            $maxOrder = $existingImages->max('upload_order') ?? 0;

            $imageData = [];
            foreach ($imagesToAdd as $index => $newPath) {
                $imageData[] = [
                    'issue_id' => $this->record->id,
                    'image_path' => $newPath,
                    'image_type' => $imageType->value,
                    'upload_order' => $maxOrder + $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Bulk insert new images
            if (!empty($imageData)) {
                DB::table('issue_images')->insert($imageData);
            }
        }

        // Update order for existing images in bulk
        $updates = [];
        foreach ($newPaths as $index => $path) {
            if (isset($existingImagesByPath[$path])) {
                $image = $existingImagesByPath[$path];
                $newOrder = $index + 1;
                if ($image->upload_order != $newOrder) {
                    $updates[] = [
                        'id' => $image->id,
                        'upload_order' => $newOrder,
                    ];
                }
            }
        }

        // Perform bulk update
        foreach ($updates as $update) {
            DB::table('issue_images')
                ->where('id', $update['id'])
                ->update(['upload_order' => $update['upload_order'], 'updated_at' => now()]);
        }
    }
}
