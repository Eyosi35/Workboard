<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateTaskRequest;
use App\Models\Project;
use App\Services\TaskService;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function store(
        CreateTaskRequest $request,
        Project $project,
        TaskService $service
    ) {
        Gate::authorize('create-task', $project);
        $validated = $request->validated();

        $user = $request->user();

        $task = $service->createTask(
            $project,
            $user,
            $validated
        );

        return response()->json([
            'message' => 'Task created successfully',
            'task' => $task,
        ], 201);
    }
}
