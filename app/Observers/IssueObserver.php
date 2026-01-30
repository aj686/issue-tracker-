<?php

namespace App\Observers;

use App\Models\Issue;
use Illuminate\Support\Facades\Cache;

class IssueObserver
{
    /**
     * Handle the Issue "created" event.
     */
    public function created(Issue $issue): void
    {
        $this->clearCaches($issue);
    }

    /**
     * Handle the Issue "updated" event.
     */
    public function updated(Issue $issue): void
    {
        $this->clearCaches($issue, $issue->getOriginal('assigned_mechanic_id'));
    }

    /**
     * Handle the Issue "deleted" event.
     */
    public function deleted(Issue $issue): void
    {
        $this->clearCaches($issue);
    }

    /**
     * Handle the Issue "restored" event.
     */
    public function restored(Issue $issue): void
    {
        $this->clearCaches($issue);
    }

    /**
     * Handle the Issue "force deleted" event.
     */
    public function forceDeleted(Issue $issue): void
    {
        $this->clearCaches($issue);
    }

    /**
     * Clear all relevant caches for an issue
     */
    protected function clearCaches(Issue $issue, $originalAssignedMechanic = null): void
    {
        // Clear estate filter cache
        Cache::forget('issue_estates');

        // Clear navigation badge cache for creator
        if ($issue->created_by_id) {
            Cache::forget('issue_badge_count_' . $issue->created_by_id);
        }

        // Clear cache for current assigned mechanic
        if ($issue->assigned_mechanic_id) {
            Cache::forget('issue_badge_count_' . $issue->assigned_mechanic_id);
        }

        // Clear cache for previous assigned mechanic if changed
        if ($originalAssignedMechanic && $originalAssignedMechanic != $issue->assigned_mechanic_id) {
            Cache::forget('issue_badge_count_' . $originalAssignedMechanic);
        }

        // Note: Admin user badge caches will expire naturally after 5 minutes
        // For more precise cache invalidation, consider using cache tags or Redis
    }
}
