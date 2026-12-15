<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommentService
{
    public function getTaskComments(Task $task)
    {
        return $task->comments()
            ->with('user:id,name,email')
            ->latest()
            ->get();
    }

    public function createComment(
        Task $task,
        User $user,
        array $data
    ) {
        return DB::transaction(function () use ($task, $user, $data) {
            return $task->comments()->create([
                'user_id' => $user->id,
                'body' => $data['body'],
            ])->load('user:id,name,email');
        });
    }
}
