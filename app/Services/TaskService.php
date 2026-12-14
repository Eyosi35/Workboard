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
    public function getAssignedTasks(User $user){
        return $user->assignedTasks()
            ->with('creator:id,name,email', 'project:id,name')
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

    public function getTaskDetail(Task $task){
        return $task->load([
            'creator:id,name,email',
            'assignee:id,name,email',
        ]);
    }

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

    public function assignTask(Task $task, User $user){
        return DB::transaction(function () use ($task, $user){
            $user_belongs_to_project = $task->project->users()
                ->where('users.id', $user->id)
                ->exists();
            
            if(!$user_belongs_to_project){
                throw ValidationException::withMessages([
                    "assigned_to" => 'User does not belong to the project'
                ]);
            }

            $task->assigned_to = $user->id;
            $task->save();

            return $task->load([
                'creator:id,name,email',
                'assignee:id,name,email',
            ]);
        });
    }

    public function removeMember(Task $task, User $user){
        return DB::transaction(function () use ($task, $user){
            $checkInvolvment = $task->project->users()
                ->where("users.id", $user->id)
                ->exists();
            
            if(!$checkInvolvment){
                throw ValidationException::withMessages([
                        "user" => "user not found in the task"
                ]);
            }
        
            $task->assigned_to = null;
            $task->save();

            return $task->refresh();
        });
    }

    public function updateTask(Task $task, Project $project, array $data){
        return DB::transaction(function () use ($task, $project, $data){
            
            if($task->project->id !== $project->id){
                throw ValidationException::withMessages([
                    'task' => "task does not belong to the project"
                ]);
            }

            if (isset($data['assigned_to'])) {
                $isMember = $project->users()
                    ->where('users.id', $data['assigned_to'])
                    ->exists();

                if (!$isMember) {
                    throw ValidationException::withMessages([
                        'assigned_to' => ['This user is not a member of the project.']
                    ]);
                }
            }

            $task->update($data);
            return $task;
        });
    }

    public function deleteTask(Task $task, Project $project){
        return DB::transaction(function () use ($task, $project){
            if($task->project->id !== $project->id){
                throw ValidationException::withMessages([
                    'task' => "task does not belong to the project"
                ]);
            }

            $task->delete();
            return $task;
        });
    }

    public function startTask(Task $task, User $user){
        return DB::transaction(function () use ($task, $user){           

            if($user->id !== $task->assigned_to){
                throw ValidationException::withMessages([
                    'user' => 'You are not assigned to this task'
                ]);
            }

            if($task->status !== "pending"){
                throw ValidationException::withMessages([
                    'status' => 'Task is already started'
                ]);
            }

            $task->status = 'in_progress';
            $task->save();

            return $task;
        });
    }

    public function submitForReview(Task $task, User $user, array $data){
        return DB::transaction(function () use ($task, $user, $data){

             if($user->id !== $task->assigned_to){
                throw ValidationException::withMessages([
                    'user' => 'You cannot submit this task since you are not assigned to it'
                ]);
            }

            if($task->status !== "in_progress"){
                throw ValidationException::withMessages([
                    'status' => 'Task is either not started or completed, or already under review'
                ]);
            }

            $filePath = null;

            if (isset($data['file'])) {
                $filePath = $data['file']->store('task-submissions', 'local');
            }

            $task->submissions()->create([
                'submitted_by' => $user->id,
                'file_path' => $filePath,
                'description' => $data['description'] ?? null,
            ]);

            $task->status = 'under_review';
            $task->save();

            return $task->load('submissions.submitter:id,name,email');
        });
    }

    public function viewSubmittedTasks(
        Project $project,
    ){
        return $project->tasks()
        ->where('status', 'under_review')
        ->with([
            'creator:id,name,email',
            'assignee:id,name,email',
            'submissions.submitter:id,name,email',
        ])
        ->latest()
        ->get();
        
    }

    public function approveSubmission(TaskSubmission $submission, User $reviewer, array $data)
    {
        return DB::transaction(function () use ($submission, $reviewer, $data) {

            $task = $submission->task;

            if ($task->status !== 'under_review') {
                throw ValidationException::withMessages([
                    'status' => ['Only tasks under review can be approved.'],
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

            return $task->load('submissions.reviews.reviewer');
        });
    }

    public function rejectSubmission(TaskSubmission $submission, User $reviewer, array $data)
    {
        return DB::transaction(function () use ($submission, $reviewer, $data) {

            $task = $submission->task;

            if ($task->status !== 'under_review') {
                throw ValidationException::withMessages([
                    'status' => ['Only tasks under review can be rejected.'],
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

            return $task->load('submissions.reviews.reviewer');
        });
    }

}

