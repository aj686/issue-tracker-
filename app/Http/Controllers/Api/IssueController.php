<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Models\User;
use App\Enums\IssueStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IssueController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Issue::with(['assignedMechanic:id,name', 'createdBy:id,name'])
            ->withCount(['problemImages', 'completedImages']);

        if ($user->isMechanic()) {
            $query->where('assigned_mechanic_id', $user->id);
        } elseif ($user->isOperator()) {
            $query->where('created_by_id', $user->id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('estate')) {
            $query->where('estate', 'like', '%' . $request->estate . '%');
        }

        $issues = $query->orderBy('issue_date', 'desc')->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $issues->map(function ($issue) {
                return $this->formatIssue($issue);
            }),
            'pagination' => [
                'total' => $issues->total(),
                'per_page' => $issues->perPage(),
                'current_page' => $issues->currentPage(),
                'last_page' => $issues->lastPage(),
            ],
        ]);
    }

    public function show($id)
    {
        $issue = Issue::with(['assignedMechanic:id,name', 'createdBy:id,name', 'images'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $this->formatIssue($issue, true),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'estate' => 'required|string|max:255',
            'issue_date' => 'required|date',
            'type_of_issue' => 'nullable|string|max:255',
            'assigned_mechanic_id' => 'nullable|exists:users,id',
            'notes' => 'nullable|string',
            'problem_images.*' => 'nullable|image|max:5120',
        ]);

        $issue = Issue::create([
            'estate' => $request->estate,
            'issue_date' => $request->issue_date,
            'type_of_issue' => $request->type_of_issue,
            'assigned_mechanic_id' => $request->assigned_mechanic_id,
            'notes' => $request->notes,
            'created_by_id' => $request->user()->id,
            'status' => IssueStatus::PENDING,
        ]);

        if ($request->hasFile('problem_images')) {
            foreach ($request->file('problem_images') as $index => $image) {
                $path = $image->store('issues/' . $issue->id . '/problems', 'public');
                $issue->images()->create([
                    'image_path' => $path,
                    'image_type' => 'problem',
                    'upload_order' => $index + 1,
                ]);
            }
        }

        $issue->load(['assignedMechanic', 'createdBy', 'images']);

        return response()->json([
            'success' => true,
            'message' => 'Issue created successfully',
            'data' => $this->formatIssue($issue, true),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $issue = Issue::findOrFail($id);

        $request->validate([
            'estate' => 'sometimes|required|string|max:255',
            'issue_date' => 'sometimes|required|date',
            'type_of_issue' => 'nullable|string|max:255',
            'status' => 'sometimes|required|in:pending,in_progress,completed',
            'assigned_mechanic_id' => 'nullable|exists:users,id',
            'task_complete_current' => 'nullable|integer|min:0',
            'task_complete_total' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
            'completed_images.*' => 'nullable|image|max:5120',
        ]);

        $issue->update($request->except(['completed_images']));

        if ($request->hasFile('completed_images')) {
            $maxOrder = $issue->completedImages()->max('upload_order') ?? 0;
            foreach ($request->file('completed_images') as $index => $image) {
                $path = $image->store('issues/' . $issue->id . '/completed', 'public');
                $issue->images()->create([
                    'image_path' => $path,
                    'image_type' => 'completed',
                    'upload_order' => $maxOrder + $index + 1,
                ]);
            }
        }

        $issue->load(['assignedMechanic', 'createdBy', 'images']);

        return response()->json([
            'success' => true,
            'message' => 'Issue updated successfully',
            'data' => $this->formatIssue($issue, true),
        ]);
    }

    public function destroy($id)
    {
        $issue = Issue::findOrFail($id);
        $issue->delete();

        return response()->json([
            'success' => true,
            'message' => 'Issue deleted successfully',
        ]);
    }

    public function uploadImages(Request $request, $id)
    {
        $issue = Issue::findOrFail($id);

        $request->validate([
            'images.*' => 'required|image|max:5120',
            'image_type' => 'required|in:problem,completed',
        ]);

        $imageType = $request->image_type;
        $maxOrder = $issue->images()->where('image_type', $imageType)->max('upload_order') ?? 0;
        $uploadedImages = [];

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('issues/' . $issue->id . '/' . $imageType, 'public');
                $imageModel = $issue->images()->create([
                    'image_path' => $path,
                    'image_type' => $imageType,
                    'upload_order' => $maxOrder + $index + 1,
                ]);

                $uploadedImages[] = [
                    'id' => $imageModel->id,
                    'url' => Storage::url($path),
                    'type' => $imageType,
                    'order' => $imageModel->upload_order,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Images uploaded successfully',
            'data' => $uploadedImages,
        ]);
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $baseQuery = Issue::query();

        // Apply role-based filtering
        if ($user->isMechanic()) {
            $baseQuery->where('assigned_mechanic_id', $user->id);
        } elseif ($user->isOperator()) {
            $baseQuery->where('created_by_id', $user->id);
        }

        // Use a single query with selectRaw for counts to reduce database calls
        $stats = $baseQuery->clone()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', ['pending'])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as in_progress', ['in_progress'])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed', ['completed'])
            ->first();

        // Get recent issues with eager loading
        $recentIssues = $baseQuery->clone()
            ->with(['assignedMechanic:id,name', 'createdBy:id,name'])
            ->withCount(['problemImages', 'completedImages'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn($issue) => $this->formatIssue($issue));

        return response()->json([
            'success' => true,
            'data' => [
                'total_issues' => (int) ($stats->total ?? 0),
                'pending' => (int) ($stats->pending ?? 0),
                'in_progress' => (int) ($stats->in_progress ?? 0),
                'completed' => (int) ($stats->completed ?? 0),
                'recent_issues' => $recentIssues,
            ],
        ]);
    }

    public function mechanics()
    {
        $mechanics = User::where('role', 'mechanic')->get(['id', 'name', 'email']);
        return response()->json([
            'success' => true,
            'data' => $mechanics,
        ]);
    }

    private function formatIssue($issue, $detailed = false)
    {
        $data = [
            'id' => $issue->id,
            'estate' => $issue->estate,
            'issue_date' => $issue->issue_date->format('Y-m-d'),
            'type_of_issue' => $issue->type_of_issue,
            'status' => $issue->status->value,
            'status_label' => $issue->status->getLabel(),
            'task_progress' => $issue->task_progress,
            'progress_percentage' => $issue->progress_percentage,
            'task_complete_current' => $issue->task_complete_current,
            'task_complete_total' => $issue->task_complete_total,
            'assigned_mechanic' => $issue->assignedMechanic ? [
                'id' => $issue->assignedMechanic->id,
                'name' => $issue->assignedMechanic->name,
            ] : null,
            'created_by' => $issue->createdBy ? [
                'id' => $issue->createdBy->id,
                'name' => $issue->createdBy->name,
            ] : null,
            'created_at' => $issue->created_at->toIso8601String(),
            'updated_at' => $issue->updated_at->toIso8601String(),
        ];

        if ($detailed) {
            $data['notes'] = $issue->notes;
            $data['problem_images'] = $issue->problemImages->map(function ($image) {
                return [
                    'id' => $image->id,
                    'url' => Storage::url($image->image_path),
                    'order' => $image->upload_order,
                ];
            });
            $data['completed_images'] = $issue->completedImages->map(function ($image) {
                return [
                    'id' => $image->id,
                    'url' => Storage::url($image->image_path),
                    'order' => $image->upload_order,
                ];
            });
        } else {
            // Use eager loaded counts to avoid N+1 queries
            $data['problem_images_count'] = $issue->problem_images_count ?? $issue->problemImages->count();
            $data['completed_images_count'] = $issue->completed_images_count ?? $issue->completedImages->count();
        }

        return $data;
    }
}
