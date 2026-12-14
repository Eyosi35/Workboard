<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignTaskRequest;
use App\Http\Requests\CreateTaskRequest;
use App\Http\Requests\RemoveUserFromTaskRequest;
use App\Http\Requests\TaskSubmissionRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{

    public function index(
        Project $project,
        TaskService $service
    ) {
        Gate::authorize('access-project', $project);

        $tasks = $service->getProjectTasks($project);

        return response()->json([
            'tasks' => $tasks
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
            'task' => $task
        ]);
    }

    public function assignedTasks(TaskService $service, Request $request){
        $user = $request->user();
        $tasks = $service->getAssignedTasks($user);

        return response()->json([
            'tasks' => $tasks,
        ]);
    }    

    public function startTask(
        Project $project,
        Task $task,
        TaskService $service,
        Request $request
    ){
        Gate::authorize("access-project", $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $user = $request->user();
        $inProgressTask = $service->startTask($task,$user);

        return response()->json([
            'message' => 'Task started successfully',
            'task' => $inProgressTask
        ]);
    }

    public function submitTask(
        Project $project,
        Task $task,
        TaskService $service,
        TaskSubmissionRequest $request
    ){
        Gate::authorize("access-project", $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

       
        $submittedTask = $service->submitForReview(
            $task,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Task submitted successfully',
            'task' => $submittedTask
        ]);
    }    
}
