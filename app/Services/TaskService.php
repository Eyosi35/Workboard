<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskReview;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskService
{
    protected ActivityService $activityService;

    public function __construct(ActivityService $activityService)
    {
        $this->activityService = $activityService;
    }

    private function loadTaskRelations(Task $task): Task
    {
        return $task->load([
            'project:id,name',
            'creator:id,name,email',
            'assignee:id,name,email',
            'submissions.submitter:id,name,email',
            'submissions.reviews.reviewer:id,name,email',
        ]);
    }

    public function getAssignedTasks(User $user)
    {
        return $user->assignedTasks()
            ->with([
                'creator:id,name,email',
                'project:id,name',
            ])
            ->latest()
            ->get();
    }

    public function getProjectTasks(Project $project)
    {
        return $project->tasks()
            ->with([
                'creator:id,name,email',
                'assignee:id,name,email',
            ])
            ->latest()
            ->get();
    }

    public function getTaskDetail(Task $task)
    {
        return $this->loadTaskRelations($task);
    }

    public function createTask(
        Project $project,
        User $user,
        array $data
    ): Task {
        return DB::transaction(function () use ($project, $user, $data) {

            $assigneeId = $data['assigned_to'] ?? null;

            if ($assigneeId !== null) {
                $isProjectMember = $project->users()
                    ->where('users.id', $assigneeId)
                    ->exists();

                if (!$isProjectMember) {
                    throw ValidationException::withMessages([
                        'assigned_to' => [
                            'The selected user is not a member of this project.',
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

            $this->activityService->log(
                $task,
                $user,
                'created',
                'Task was created.'
            );

            return $this->loadTaskRelations($task);
        });
    }

    public function assignTask(
        Task $task,
        User $assignedUser,
        User $actor
    ): Task {
        return DB::transaction(function () use ($task, $assignedUser, $actor) {

            $userBelongsToProject = $task->project->users()
                ->where('users.id', $assignedUser->id)
                ->exists();

            if (!$userBelongsToProject) {
                throw ValidationException::withMessages([
                    'email' => [
                        'User does not belong to this project.',
                    ],
                ]);
            }

            $task->assigned_to = $assignedUser->id;
            $task->save();

            $this->activityService->log(
                $task,
                $actor,
                'assigned',
                "Task was assigned to {$assignedUser->name}.",
                ['assigned_user_id' => $assignedUser->id]
            );

            return $this->loadTaskRelations($task);
        });
    }

    public function removeMember(
        Task $task,
        User $assignedUser,
        User $actor
    ): Task {
        return DB::transaction(function () use ($task, $assignedUser, $actor) {

            if ($task->assigned_to !== $assignedUser->id) {
                throw ValidationException::withMessages([
                    'email' => [
                        'This user is not assigned to this task.',
                    ],
                ]);
            }

            $task->assigned_to = null;
            $task->save();

            $this->activityService->log(
                $task,
                $actor,
                'unassigned',
                "User {$assignedUser->name} was unassigned from the task.",
                ['unassigned_user_id' => $assignedUser->id]
            );

            return $this->loadTaskRelations($task);
        });
    }

    public function updateTask(
        Task $task,
        Project $project,
        array $data,
        User $user
    ): Task {
        return DB::transaction(function () use ($task, $project, $data, $user) {

            if ($task->project_id !== $project->id) {
                throw ValidationException::withMessages([
                    'task' => [
                        'Task does not belong to this project.',
                    ],
                ]);
            }

            if (isset($data['assigned_to'])) {
                $isMember = $project->users()
                    ->where('users.id', $data['assigned_to'])
                    ->exists();

                if (!$isMember) {
                    throw ValidationException::withMessages([
                        'assigned_to' => [
                            'This user is not a member of the project.',
                        ],
                    ]);
                }
            }

            $task->update($data);

            $this->activityService->log(
                $task,
                $user,
                'updated',
                'Task details were updated.',
                ['changes' => $task->getChanges()]
            );

            return $this->loadTaskRelations($task);
        });
    }

    public function deleteTask(Task $task, Project $project): Task
    {
        return DB::transaction(function () use ($task, $project) {

            if ($task->project_id !== $project->id) {
                throw ValidationException::withMessages([
                    'task' => [
                        'Task does not belong to this project.',
                    ],
                ]);
            }

            $task->delete();

            return $task;
        });
    }

    public function startTask(Task $task, User $user): Task
    {
        return DB::transaction(function () use ($task, $user) {

            if ($user->id !== $task->assigned_to) {
                throw ValidationException::withMessages([
                    'user' => [
                        'You are not assigned to this task.',
                    ],
                ]);
            }

            if ($task->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Only pending tasks can be started.',
                    ],
                ]);
            }

            $task->status = 'in_progress';
            $task->save();

            $this->activityService->log(
                $task,
                $user,
                'started',
                'Task was started.'
            );

            return $this->loadTaskRelations($task);
        });
    }

    public function submitForReview(
        Task $task,
        User $user,
        array $data
    ): Task {
        return DB::transaction(function () use ($task, $user, $data) {

            $task = Task::whereKey($task->id)
                    ->lockForUpdate()
                    ->firstOrFail();
                    
            if ($user->id !== $task->assigned_to) {
                throw ValidationException::withMessages([
                    'user' => [
                        'You cannot submit this task because you are not assigned to it.',
                    ],
                ]);
            }

            if ($task->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Only tasks in progress can be submitted for review.',
                    ],
                ]);
            }

            $filePath = null;

            if (isset($data['file'])) {
                $filePath = $data['file']->store(
                    'task-submissions',
                    'local'
                );
            }

            $submission = $task->submissions()->create([
                'submitted_by' => $user->id,
                'file_path' => $filePath,
                'description' => $data['description'] ?? null,
            ]);

            $task->status = 'under_review';
            $task->save();

            $this->activityService->log(
                $task,
                $user,
                'submitted',
                'Task was submitted for review.',
                ['submission_id' => $submission->id]
            );

            return $this->loadTaskRelations($task);
        });
    }

    public function viewSubmittedTasks(Project $project)
    {
        return $project->tasks()
            ->where('status', 'under_review')
            ->with([
                'creator:id,name,email',
                'assignee:id,name,email',
                'submissions.submitter:id,name,email',
                'submissions.reviews.reviewer:id,name,email',
            ])
            ->latest()
            ->get();
    }

    public function approveSubmission(
        TaskSubmission $submission,
        User $reviewer,
        array $data
    ): Task {
        return DB::transaction(function () use ($submission, $reviewer, $data) {

            $task = Task::whereKey($submission->task_id)
                ->lockForUpdate()
                ->firstOrFail();

            $submission = TaskSubmission::whereKey($submission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($task->status !== 'under_review') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Only tasks under review can be approved.',
                    ],
                ]);
            }

            if ($submission->reviews()->exists()) {
                throw ValidationException::withMessages([
                    'submission' => [
                        'This submission has already been reviewed.',
                    ],
                ]);
            }

            TaskReview::create([
                'task_submission_id' => $submission->id,
                'reviewed_by' => $reviewer->id,
                'decision' => 'approved',
                'feedback' => $data['feedback'] ?? null,
            ]);

            $task->status = 'completed';
            $task->save();

            $this->activityService->log(
                $task,
                $reviewer,
                'approved',
                'Task submission was approved.',
                [
                    'submission_id' => $submission->id,
                    'feedback' => $data['feedback'] ?? null,
                ]
            );

            return $this->loadTaskRelations($task);
        });
    }

    public function rejectSubmission(
        TaskSubmission $submission,
        User $reviewer,
        array $data
    ): Task {
        return DB::transaction(function () use ($submission, $reviewer, $data) {

            $task = Task::whereKey($submission->task_id)
                ->lockForUpdate()
                ->firstOrFail();

            $submission = TaskSubmission::whereKey($submission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($task->status !== 'under_review') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Only tasks under review can be rejected.',
                    ],
                ]);
            }

            if ($submission->reviews()->exists()) {
                throw ValidationException::withMessages([
                    'submission' => [
                        'This submission has already been reviewed.',
                    ],
                ]);
            }

            TaskReview::create([
                'task_submission_id' => $submission->id,
                'reviewed_by' => $reviewer->id,
                'decision' => 'rejected',
                'feedback' => $data['feedback'],
            ]);

            $task->status = 'in_progress';
            $task->save();

            $this->activityService->log(
                $task,
                $reviewer,
                'rejected',
                'Task submission was rejected.',
                [
                    'submission_id' => $submission->id,
                    'feedback' => $data['feedback'],
                ]
            );

            return $this->loadTaskRelations($task);
        });
    }
}
