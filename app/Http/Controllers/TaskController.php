<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskSubmissionRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function index(Project $project, TaskService $service)
    {
        Gate::authorize('access-project', $project);

        $tasks = $service->getProjectTasks($project);

        return response()->json([
            'tasks' => TaskResource::collection($tasks),
        ]);
    }

    public function show(
        Project $project,
        Task $task,
        TaskService $service
    ) {
        Gate::authorize('access-project', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $task = $service->getTaskDetail($task);

        return response()->json([
            'task' => new TaskResource($task),
        ]);
    }

    public function assignedTasks(
        TaskService $service,
        Request $request
    ) {
        $tasks = $service->getAssignedTasks($request->user());

        return response()->json([
            'tasks' => TaskResource::collection($tasks),
        ]);
    }

    public function startTask(
        Project $project,
        Task $task,
        TaskService $service,
        Request $request
    ) {
        Gate::authorize('access-project', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $inProgressTask = $service->startTask(
            $task,
            $request->user()
        );

        return response()->json([
            'message' => 'Task started successfully',
            'task' => new TaskResource($inProgressTask),
        ]);
    }

    public function submitTask(
        Project $project,
        Task $task,
        TaskService $service,
        TaskSubmissionRequest $request
    ) {
        Gate::authorize('access-project', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $submittedTask = $service->submitForReview(
            $task,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Task submitted successfully',
            'task' => new TaskResource($submittedTask),
        ]);
    }
}
