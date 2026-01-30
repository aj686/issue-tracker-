<?php

namespace App\Exports;

use App\Models\Issue;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class IssuesExport implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithChunkReading
{
    protected $filters;

    public function __construct($filters = [])
    {
        $this->filters = $filters;
    }

    /**
     * Build and return the query for export
     * Using FromQuery instead of FromCollection for better memory efficiency with large datasets
     */
    public function query()
    {
        try {
            // Eager load relationships and counts to avoid N+1 queries
            $query = Issue::query()
                ->with(['assignedMechanic:id,name', 'createdBy:id,name'])
                ->withCount(['problemImages', 'completedImages'])
                ->orderBy('issue_date', 'desc');

            // Filter by specific IDs (for "Export Selected")
            if (isset($this->filters['ids']) && !empty($this->filters['ids'])) {
                $query->whereIn('id', $this->filters['ids']);
            }

            if (isset($this->filters['status']) && !empty($this->filters['status'])) {
                $query->whereIn('status', $this->filters['status']);
            }

            if (isset($this->filters['estate']) && !empty($this->filters['estate'])) {
                $query->whereIn('estate', $this->filters['estate']);
            }

            if (isset($this->filters['assigned_mechanic_id']) && !empty($this->filters['assigned_mechanic_id'])) {
                $query->whereIn('assigned_mechanic_id', $this->filters['assigned_mechanic_id']);
            }

            if (isset($this->filters['date_from'])) {
                $query->whereDate('issue_date', '>=', $this->filters['date_from']);
            }

            if (isset($this->filters['date_to'])) {
                $query->whereDate('issue_date', '<=', $this->filters['date_to']);
            }

            // Apply role-based filtering for security
            // STANDARD AUTH PATTERN: When using auth()->user() multiple times,
            // assign to variable and check for null before accessing properties
            $user = auth()->user();

            if (!$user) {
                // Return query that returns no results if no user is authenticated
                Log::warning('IssuesExport: Attempted export without authenticated user');
                return $query->whereRaw('1 = 0'); // Empty result set
            }

            // After null check, safe to access $user properties
            if ($user->isMechanic()) {
                $query->where('assigned_mechanic_id', $user->id);
            } elseif ($user->isOperator()) {
                $query->where('created_by_id', $user->id);
            }
            // Admin users can see all issues (no additional filtering)

            return $query;
        } catch (\Exception $e) {
            Log::error('IssuesExport query error: ' . $e->getMessage());
            // Return empty query on error
            return Issue::query()->whereRaw('1 = 0');
        }
    }

    /**
     * Process export in chunks for better memory efficiency
     *
     * @return int
     */
    public function chunkSize(): int
    {
        return 1000;
    }

    public function headings(): array
    {
        return [
            'ID', 'Estate', 'Issue Date', 'Type of Issue', 'Status',
            'Progress', 'Tasks Completed', 'Total Tasks', 'Assigned Mechanic',
            'Created By', 'Problem Images Count', 'Completed Images Count',
            'Notes', 'Created At', 'Last Updated',
        ];
    }

    /**
     * Map each issue to an array for export
     * Using ISO date format (Y-m-d) for better Excel compatibility and sorting
     *
     * @param Issue $issue
     * @return array
     */
    public function map($issue): array
    {
        try {
            return [
                $issue->id ?? '',
                $issue->estate ?? '',
                // ISO format for better Excel sorting and international consistency
                $issue->issue_date ? $issue->issue_date->format('Y-m-d') : '',
                $issue->type_of_issue ?? '',
                $issue->status ? $issue->status->getLabel() : 'Unknown',
                ($issue->progress_percentage ?? 0) . '%',
                $issue->task_complete_current ?? 0,
                $issue->task_complete_total ?? 0,
                $issue->assignedMechanic?->name ?? 'Not Assigned',
                $issue->createdBy?->name ?? 'N/A',
                // Use eager loaded counts to avoid N+1 queries
                $issue->problem_images_count ?? 0,
                $issue->completed_images_count ?? 0,
                strip_tags($issue->notes ?? ''),
                // ISO format with time for timestamps
                $issue->created_at ? $issue->created_at->format('Y-m-d H:i:s') : '',
                $issue->updated_at ? $issue->updated_at->format('Y-m-d H:i:s') : '',
            ];
        } catch (\Exception $e) {
            Log::error('IssuesExport map error for issue ' . ($issue->id ?? 'unknown') . ': ' . $e->getMessage());
            // Return a row with the ID and error indicator
            return [
                $issue->id ?? '',
                'ERROR',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'Error processing this record',
                '',
                '',
            ];
        }
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4F46E5']
                ],
            ],
        ];
    }
}
