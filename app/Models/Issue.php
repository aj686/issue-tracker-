<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\IssueStatus;
use Illuminate\Database\Eloquent\Builder;

class Issue extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'estate',
        'issue_date',
        'type_of_issue',
        'status',
        'task_complete_current',
        'task_complete_total',
        'notes',
        'assigned_mechanic_id',
        'created_by_id',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'status' => IssueStatus::class,
    ];

    protected $appends = ['task_progress', 'progress_percentage'];

    public function assignedMechanic()
    {
        return $this->belongsTo(User::class, 'assigned_mechanic_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function images()
    {
        return $this->hasMany(IssueImage::class)->orderBy('upload_order');
    }

    public function problemImages()
    {
        return $this->images()->where('image_type', 'problem');
    }

    public function completedImages()
    {
        return $this->images()->where('image_type', 'completed');
    }

    public function getTaskProgressAttribute(): string
    {
        return "{$this->task_complete_current}/{$this->task_complete_total}";
    }

    public function getProgressPercentageAttribute(): float
    {
        if ($this->task_complete_total == 0) return 0;
        return round(($this->task_complete_current / $this->task_complete_total) * 100, 2);
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isMechanic()) {
            return $query->where('assigned_mechanic_id', $user->id);
        }

        if ($user->isOperator()) {
            return $query->where('created_by_id', $user->id);
        }

        return $query;
    }
}
