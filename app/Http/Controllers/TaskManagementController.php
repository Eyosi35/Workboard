<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignTaskRequest;
use App\Http\Requests\CreateTaskRequest;
use App\Http\Requests\RemoveUserFromTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Support\Facades\Gate;

class TaskManagementController extends Controller
{
    public function store(
        CreateTaskRequest $request,
        Project $project,
        TaskService $service
    ) {
        Gate::authorize('manage-tasks', $project);

        $task = $service->createTask(
            $project,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Task created successfully',
            'task' => new TaskResource($task),
        ], 201);
    }

    public function assign(
        AssignTaskRequest $request,
        Project $project,
        Task $task,
        TaskService $service
    ) {
        Gate::authorize('manage-tasks', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $user = User::where(
            'email',
            $request->validated('email')
        )->firstOrFail();

        $assignedTask = $service->assignTask(
            $task,
            $user,
            $request->user()
        );

        return response()->json([
            'message' => 'Task assigned successfully',
            'task' => new TaskResource($assignedTask),
        ]);
    }

    public function removeMember(
        TaskService $service,
        Project $project,
        Task $task,
        RemoveUserFromTaskRequest $request
    ) {
        Gate::authorize('manage-tasks', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $user = User::where(
            'email',
            $request->validated('email')
        )->firstOrFail();

        $updatedTask = $service->removeMember(
            $task,
            $user,
            $request->user()
        );

        return response()->json([
            'message' => 'User unassigned from task successfully',
            'task' => new TaskResource($updatedTask),
        ]);
    }

    public function update(
        UpdateTaskRequest $request,
        Project $project,
        Task $task,
        TaskService $service
    ) {
        Gate::authorize('manage-tasks', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $updatedTask = $service->updateTask(
            $task,
            $project,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'Task updated successfully',
            'task' => new TaskResource($updatedTask),
        ]);
    }

    public function deleteTask(
        Project $project,
        Task $task,
        TaskService $service
    ) {
        Gate::authorize('manage-tasks', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $service->deleteTask($task, $project);

        return response()->json([
            'message' => 'Task deleted successfully',
        ]);
    }
}
