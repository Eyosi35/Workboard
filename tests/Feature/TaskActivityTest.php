
<?php

use App\Models\Organization;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivity;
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
    ]);
});

test('project member can view task activities', function () {
    TaskActivity::create([
        'task_id' => $this->task->id,
        'user_id' => $this->employee->id,
        'action' => 'started',
        'description' => 'Task was started.',
        'properties' => ['status' => 'in_progress'],
    ]);

    $this->actingAs($this->employee)
        ->getJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/activities")
        ->assertOk()
        ->assertJsonFragment([
            'action' => 'started',
            'description' => 'Task was started.',
        ]);
});

test('task activities include their associated user', function () {
    TaskActivity::create([
        'task_id' => $this->task->id,
        'user_id' => $this->employee->id,
        'action' => 'started',
        'description' => 'Task was started.',
        'properties' => [],
    ]);

    $this->actingAs($this->employee)
        ->getJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/activities")
        ->assertOk()
        ->assertJsonFragment([
            'name' => $this->employee->name,
            'email' => $this->employee->email,
        ]);
});

test('task activities are returned newest first', function () {
    $older = TaskActivity::create([
        'task_id' => $this->task->id,
        'user_id' => $this->employee->id,
        'action' => 'created',
        'description' => 'Task was created.',
    ]);

    $newer = TaskActivity::create([
        'task_id' => $this->task->id,
        'user_id' => $this->employee->id,
        'action' => 'started',
        'description' => 'Task was started.',
    ]);

    $older->update(['created_at' => now()->subMinute()]);
    $newer->update(['created_at' => now()]);

    $response = $this->actingAs($this->employee)
        ->getJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/activities")
        ->assertOk();

    $activities = $response->json('data');

    expect($activities[0]['action'])->toBe('started')
        ->and($activities[1]['action'])->toBe('created');
});

test('project member cannot view activities of a task outside the project', function () {
    $anotherProject = Project::factory()->create([
        'organization_id' => $this->organization->id,
        'created_by' => $this->admin->id,
    ]);

    $anotherTask = Task::factory()->create([
        'project_id' => $anotherProject->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->employee)
        ->getJson("/api/projects/{$this->project->id}/tasks/{$anotherTask->id}/activities")
        ->assertForbidden();
});

test('non project member cannot view task activities', function () {
    $outsider = User::factory()->create();

    $this->actingAs($outsider)
        ->getJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/activities")
        ->assertForbidden();
});

test('activity records are created when an employee starts a task', function () {
    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/start")
        ->assertOk();

    $this->assertDatabaseHas('task_activities', [
        'task_id' => $this->task->id,
        'user_id' => $this->employee->id,
        'action' => 'started',
    ]);
});

test('activity records are created when an employee submits a task', function () {
    $this->task->update(['status' => 'in_progress']);

    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/submit-for-review", [
            'description' => 'Work completed.',
        ])
        ->assertOk();

    $this->assertDatabaseHas('task_activities', [
        'task_id' => $this->task->id,
        'user_id' => $this->employee->id,
        'action' => 'submitted',
    ]);
});

test('activity records are created when an admin creates a task', function () {
    $this->actingAs($this->admin)
        ->postJson("/api/projects/{$this->project->id}/tasks", [
            'title' => 'New test task',
            'description' => 'Testing task creation activity.',
        ])
        ->assertCreated();

    $this->assertDatabaseHas('task_activities', [
        'user_id' => $this->admin->id,
        'action' => 'created',
        'description' => 'Task was created.',
    ]);
});

test('activity records are deleted when their task is deleted', function () {
    $activity = TaskActivity::create([
        'task_id' => $this->task->id,
        'user_id' => $this->employee->id,
        'action' => 'started',
        'description' => 'Task was started.',
    ]);

    $this->task->delete();

    $this->assertDatabaseMissing('task_activities', [
        'id' => $activity->id,
    ]);
});
