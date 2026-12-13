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

    public function store(
        CreateTaskRequest $request,
        Project $project,
        TaskService $service
    ) {
        
        Gate::authorize('access-project', $project);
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

    public function assign(
    AssignTaskRequest $request,
    Project $project,
    Task $task,
    TaskService $service
    ) {
        Gate::authorize('access-project', $project);

        if ($task->project_id !== $project->id) {
            abort(404, 'Task does not belong to this project.');
        }

        $user = User::findOrFail($request->validated('assigned_to'));

        $assignedTask = $service->assignTask($task, $user);

        return response()->json([
            'message' => 'Task assigned successfully',
            'task' => $assignedTask,
        ]);
    }

    public function delete(
        TaskService $service, 
        Project $project,
        Task $task,
        RemoveUserFromTaskRequest $request
    ){
        Gate::authorize("access-project", $project);

        $user = User::where('email', $request->validated('email'))->firstOrFail();

        $service->removeMember($task, $user);

        return response()->json([
            "message" => "User removed from task successfullu"
        ]);
    }

    public function assignedTasks(TaskService $service, Request $request)
    {
        $user = $request->user();
        $tasks = $service->getAssignedTasks($user);

        return response()->json([
            'tasks' => $tasks,
        ]);
    }

    public function update(
        TaskService $service, 
        Project $project,
        Task $task,  
        UpdateTaskRequest $request  
    ){
        Gate::authorize("access-project", $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $validated = $request->validated();
        $updatedTask = $service->updateTask($task, $project, $validated);
    
        return response()->json([
            'message' => "Task updated Successfully",
            'task' => $updatedTask
        ]);
    }

    public function deleteTask(
        Project $project,    
        Task $task,
        TaskService $service    
    ){
        Gate::authorize("access-project", $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $service->deleteTask($task, $project);

        return response()->json([
            'message' => "Task deleted successfully"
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
