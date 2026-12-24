
<?php

use App\Models\Organization;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->employee = User::factory()->create();

    $this->organization = Organization::factory()->create();

    $this->organization->users()->attach($this->admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $this->organization->users()->attach($this->employee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    $this->project = Project::factory()->create([
        'organization_id' => $this->organization->id,
        'created_by' => $this->admin->id,
    ]);

    $this->project->users()->attach($this->admin->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $this->project->users()->attach($this->employee->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $this->task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
        'assigned_to' => $this->employee->id,
        'status' => 'pending',
    ]);
});

test('assigned employee can start a pending task', function () {
    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/start")
        ->assertOk();

    expect($this->task->fresh()->status)->toBe('in_progress');
});

test('employee cannot start a task assigned to someone else', function () {
    $otherEmployee = User::factory()->create();

    $this->actingAs($otherEmployee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/start")
        ->assertForbidden();

    expect($this->task->fresh()->status)->toBe('pending');
});

test('employee cannot start a task that is not pending', function () {
    $this->task->update(['status' => 'in_progress']);

    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/start")
        ->assertUnprocessable();

    expect($this->task->fresh()->status)->toBe('in_progress');
});

test('assigned employee can submit an in progress task for review', function () {
    $this->task->update(['status' => 'in_progress']);

    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/submit-for-review", [
            'description' => 'The task has been completed.',
        ])
        ->assertOk();

    expect($this->task->fresh()->status)->toBe('under_review');

    $this->assertDatabaseHas('task_submissions', [
        'task_id' => $this->task->id,
        'submitted_by' => $this->employee->id,
        'description' => 'The task has been completed.',
    ]);
});

test('employee cannot submit a task assigned to someone else', function () {
    $otherEmployee = User::factory()->create();

    // First, make them an organization member.
    $this->organization->users()->attach($otherEmployee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    // Then, make them a project member.
    $this->project->users()->attach($otherEmployee->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $this->task->update(['status' => 'in_progress']);

    $this->actingAs($otherEmployee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/submit-for-review")
        ->assertUnprocessable();

    expect($this->task->fresh()->status)->toBe('in_progress');
});

test('employee cannot submit a task that is not in progress', function () {
    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/submit-for-review")
        ->assertUnprocessable();

    expect($this->task->fresh()->status)->toBe('pending');
});

test('admin can approve a submitted task', function () {
    $this->task->update(['status' => 'under_review']);

    $submission = $this->task->submissions()->create([
        'submitted_by' => $this->employee->id,
        'description' => 'Completed work.',
        'file_path' => null,
    ]);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/submissions/{$submission->id}/approve", [
            'feedback' => 'Good work.',
        ])
        ->assertOk();

    expect($this->task->fresh()->status)->toBe('completed');

    $this->assertDatabaseHas('task_reviews', [
        'task_submission_id' => $submission->id,
        'reviewed_by' => $this->admin->id,
        'decision' => 'approved',
        'feedback' => 'Good work.',
    ]);
});

test('admin can reject a submitted task', function () {
    $this->task->update(['status' => 'under_review']);

    $submission = $this->task->submissions()->create([
        'submitted_by' => $this->employee->id,
        'description' => 'Completed work.',
        'file_path' => null,
    ]);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/submissions/{$submission->id}/reject", [
            'feedback' => 'Please correct the remaining issues.',
        ])
        ->assertOk();

    expect($this->task->fresh()->status)->toBe('in_progress');

    $this->assertDatabaseHas('task_reviews', [
        'task_submission_id' => $submission->id,
        'reviewed_by' => $this->admin->id,
        'decision' => 'rejected',
        'feedback' => 'Please correct the remaining issues.',
    ]);
});

test('rejecting a task requires feedback', function () {
    $this->task->update(['status' => 'under_review']);

    $submission = $this->task->submissions()->create([
        'submitted_by' => $this->employee->id,
        'description' => 'Completed work.',
        'file_path' => null,
    ]);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/submissions/{$submission->id}/reject")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('feedback');

    expect($this->task->fresh()->status)->toBe('under_review');
});

test('regular project member cannot approve a submitted task', function () {
    $this->task->update(['status' => 'under_review']);

    $submission = $this->task->submissions()->create([
        'submitted_by' => $this->employee->id,
        'description' => 'Completed work.',
        'file_path' => null,
    ]);

    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/submissions/{$submission->id}/approve")
        ->assertForbidden();

    expect($this->task->fresh()->status)->toBe('under_review');
});

test('admin cannot review a submission belonging to another task', function () {
    $anotherTask = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
        'assigned_to' => $this->employee->id,
        'status' => 'under_review',
    ]);

    $submission = $anotherTask->submissions()->create([
        'submitted_by' => $this->employee->id,
        'description' => 'Another task submission.',
        'file_path' => null,
    ]);

    $this->task->update(['status' => 'under_review']);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/submissions/{$submission->id}/approve")
        ->assertNotFound();

    expect($this->task->fresh()->status)->toBe('under_review');
});

test('admin cannot approve a task that is not under review', function () {
    $submission = $this->task->submissions()->create([
        'submitted_by' => $this->employee->id,
        'description' => 'Completed work.',
        'file_path' => null,
    ]);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/submissions/{$submission->id}/approve")
        ->assertUnprocessable();

    expect($this->task->fresh()->status)->toBe('pending');
});
