<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Models\TaskActivity;

class ActivityService
{
    public function log(
        Task $task,
        ?User $user,
        string $action,
        string $description,
        array $properties = []
    ): TaskActivity {
        return TaskActivity::create([
            'task_id' => $task->id,
            'user_id' => $user?->id,
            'action' => $action,
            'description' => $description,
            'properties' => $properties ?: null,
        ]);
    }
}