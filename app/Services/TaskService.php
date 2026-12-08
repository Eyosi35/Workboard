<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function createTask(Project $project,User $user,array $data
    ): Task {
        return DB::transaction(function () use ($project,$user,$data){
            $assigneeId = $data['assigned_to'] ?? null;

            if ($assigneeId !== null) {
                $isProjectMember = $project->users()
                    ->where('users.id', $assigneeId)
                    ->exists();

                if (!$isProjectMember) {
                    throw ValidationException::withMessages([
                        'assigned_to' => [
                            'The selected user is not a member of this project.'
                        ],
                    ]);
                }
            }

            $task = $project->tasks()->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'created_by' => $user->id,
                'assigned_to' => $assigneeId,
                'status' => 'pending',
                'due_date' => $data['due_date'] ?? null,
            ]);

            return $task->load([
                'creator:id,name,email',
                'assignee:id,name,email',
            ]);
        });
    }
}
