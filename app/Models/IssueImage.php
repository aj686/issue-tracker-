<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Enums\ImageType;

class IssueImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'issue_id',
        'image_path',
        'image_type',
        'upload_order',
    ];

    protected $casts = [
        'image_type' => ImageType::class,
    ];

    protected $appends = ['image_url'];

    public function issue()
    {
        return $this->belongsTo(Issue::class);
    }

    public function getImageUrlAttribute(): string
    {
        return Storage::url($this->image_path);
    }

    protected static function booted()
    {
        static::deleting(function ($image) {
            if (Storage::exists($image->image_path)) {
                Storage::delete($image->image_path);
            }
        });
    }
}
