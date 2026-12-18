<?php

namespace App\Http\Controllers;

use App\Http\Resources\TaskActivityResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\Gate;

class TaskActivityController extends Controller
{
    public function index(Project $project, Task $task)
    {
        Gate::authorize('access-project', $project);

        Gate::authorize('task-belongs-to-project', [
            $project,
            $task,
        ]);

        $activities = $task->activities()
            ->with('user:id,name,email')
            ->latest()
            ->get();

        return TaskActivityResource::collection($activities);
    }
}