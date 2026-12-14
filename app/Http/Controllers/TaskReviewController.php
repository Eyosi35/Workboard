<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\TaskService;
use Illuminate\Support\Facades\Gate;

class TaskReviewController extends Controller
{
    public function index(Project $project, TaskService $service)
    {
        Gate::authorize('manage-tasks', $project);
        $tasks = $service->viewSubmittedTasks($project);

        return response()->json([
            'message' => 'Tasks pending review retrieved successfully',
            'tasks' => $tasks,
        ]);
    }
}