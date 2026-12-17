<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApproveTaskRequest;
use App\Http\Requests\RejectTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubmission;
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
            'tasks' => TaskResource::collection($tasks),
        ]);
    }

    public function approve(
        Project $project,
        Task $task,
        TaskSubmission $submission,
        ApproveTaskRequest $request,
        TaskService $service
    ) {
        Gate::authorize('manage-tasks', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        abort_if($submission->task_id !== $task->id, 404);

        $reviewedTask = $service->approveSubmission(
            $submission,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Task approved successfully',
            'task' => new TaskResource($reviewedTask),
        ]);
    }

    public function reject(
        Project $project,
        Task $task,
        TaskSubmission $submission,
        RejectTaskRequest $request,
        TaskService $service
    ) {
        Gate::authorize('manage-tasks', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        abort_if($submission->task_id !== $task->id, 404);

        $reviewedTask = $service->rejectSubmission(
            $submission,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Task rejected successfully',
            'task' => new TaskResource($reviewedTask),
        ]);
    }
}
