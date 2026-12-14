<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignTaskRequest;
use App\Http\Requests\CreateTaskRequest;
use App\Http\Requests\RemoveUserFromTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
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
        Gate::authorize('manage-tasks', $project);
        Gate::authorize('task-belongs-to-project', [$project,$task]);

        $user = User::where('email', $request->validated('email'))->firstOrFail();
        $assignedTask = $service->assignTask($task, $user);

        return response()->json([
            'message' => 'Task assigned successfully',
            'task' => $assignedTask,
        ]);
    }

    public function removeMember(
        TaskService $service, 
        Project $project,
        Task $task,
        RemoveUserFromTaskRequest $request
    ){
        Gate::authorize('manage-tasks', $project);

        $user = User::where('email', $request->validated('email'))->firstOrFail();

        $service->removeMember($task, $user);

        return response()->json([
            "message" => "User removed from task successfullu"
        ]);
    }

    public function update(
        TaskService $service, 
        Project $project,
        Task $task,  
        UpdateTaskRequest $request  
    ){
        Gate::authorize('manage-tasks', $project);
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
        Gate::authorize('manage-tasks', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $service->deleteTask($task, $project);

        return response()->json([
            'message' => "Task deleted successfully"
        ]);
    }    

    public function submittedTasks(){
        
    }
}
