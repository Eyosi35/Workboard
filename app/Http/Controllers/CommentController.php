<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\Comment;
use App\Services\CommentService;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\UpdateCommentRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(
        Project $project,
        Task $task,
        CommentService $service
    ) {
        Gate::authorize('access-project', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        return response()->json([
            'comments' => $service->getTaskComments($task),
        ]);
    }

    public function store(
        Project $project,
        Task $task,
        StoreCommentRequest $request,
        CommentService $service
    ) {
        Gate::authorize('access-project', $project);
        Gate::authorize('task-belongs-to-project', [$project, $task]);

        $comment = $service->createComment(
            $task,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Comment added successfully',
            'comment' => $comment,
        ], 201);
    }
}
