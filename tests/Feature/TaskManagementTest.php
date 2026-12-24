<?php

use App\Models\User;
use App\Models\Organization;
use App\Models\Project;
use Illuminate\Support\Str;
use App\Models\Task;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->organization = Organization::factory()->create();

    $this->organization->users()->attach($this->admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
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
});

test('project admin can create a task', function () {
    $response = $this->actingAs($this->admin)
        ->postJson("/api/projects/{$this->project->id}/tasks", [
            'title' => 'Implement User Authentication',
            'description' => 'Implement login and registration.',
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

    $response->assertCreated()
        ->assertJsonPath('task.title', 'Implement User Authentication')
        ->assertJsonPath('task.status', 'pending');

    $this->assertDatabaseHas('tasks', [
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
        'title' => 'Implement User Authentication',
    ]);
});

test('regular project member cannot create a task', function () {
    $employee = User::factory()->create();

    $this->organization->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    $this->project->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $this->actingAs($employee)
        ->postJson("/api/projects/{$this->project->id}/tasks", [
            'title' => 'Unauthorized Task',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('tasks', [
        'title' => 'Unauthorized Task',
        'project_id' => $this->project->id,
    ]);
});

test('task creation requires a title', function () {
    $this->actingAs($this->admin)
        ->postJson("/api/projects/{$this->project->id}/tasks", [
            'description' => 'A task without a title.',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('title');

    $this->assertDatabaseMissing('tasks', [
        'project_id' => $this->project->id,
    ]);
});


test('admin can assign a task to a project member', function () {
    $employee = User::factory()->create();

    $this->organization->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    $this->project->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->postJson("/api/projects/{$this->project->id}/tasks/{$task->id}/assign", [
            'email' => $employee->email,
        ])
        ->assertOk();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'assigned_to' => $employee->id,
    ]);
});

test('admin cannot assign a task to someone outside the project', function () {
    $outsider = User::factory()->create();

    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->postJson("/api/projects/{$this->project->id}/tasks/{$task->id}/assign", [
            'email' => $outsider->email,
        ])
        ->assertUnprocessable();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'assigned_to' => null,
    ]);
});

test('regular project member cannot assign tasks', function () {
    $employee = User::factory()->create();

    $this->organization->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    $this->project->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($employee)
        ->postJson("/api/projects/{$this->project->id}/tasks/{$task->id}/assign", [
            'email' => $employee->email,
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'assigned_to' => null,
    ]);
});

test('assigning a task requires a valid email', function () {
    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->postJson("/api/projects/{$this->project->id}/tasks/{$task->id}/assign", [
            'email' => 'invalid-email',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});


test('admin can unassign a user from a task', function () {
    $employee = User::factory()->create();

    $this->organization->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    $this->project->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
        'assigned_to' => $employee->id,
    ]);

    $this->actingAs($this->admin)
        ->deleteJson("/api/projects/{$this->project->id}/tasks/{$task->id}/unassign", [
            'email' => $employee->email,
        ])
        ->assertOk();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'assigned_to' => null,
    ]);
});

test('admin cannot unassign a user who is not assigned to the task', function () {
    $employee = User::factory()->create();

    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->deleteJson("/api/projects/{$this->project->id}/tasks/{$task->id}/unassign", [
            'email' => $employee->email,
        ])
        ->assertUnprocessable();
});

test('regular project member cannot unassign tasks', function () {
    $employee = User::factory()->create();

    $this->organization->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    $this->project->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
        'assigned_to' => $employee->id,
    ]);

    $this->actingAs($employee)
        ->deleteJson("/api/projects/{$this->project->id}/tasks/{$task->id}/unassign", [
            'email' => $employee->email,
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'assigned_to' => $employee->id,
    ]);
});


test('admin can update a task', function () {
    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
        'title' => 'Old Task Title',
    ]);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$task->id}", [
            'title' => 'Updated Task Title',
            'description' => 'Updated description.',
        ])
        ->assertOk()
        ->assertJsonPath('task.title', 'Updated Task Title');

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'title' => 'Updated Task Title',
        'description' => 'Updated description.',
    ]);
});

test('admin can update only selected task fields', function () {
    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
        'title' => 'Original Title',
        'description' => 'Original Description',
    ]);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$task->id}", [
            'title' => 'New Title',
        ])
        ->assertOk();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'title' => 'New Title',
        'description' => 'Original Description',
    ]);
});

test('regular project member cannot update a task', function () {
    $employee = User::factory()->create();

    $this->organization->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    $this->project->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
        'title' => 'Original Title',
    ]);

    $this->actingAs($employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$task->id}", [
            'title' => 'Unauthorized Update',
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'title' => 'Original Title',
    ]);
});

test('task update rejects a past due date', function () {
    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$task->id}", [
            'due_date' => now()->subDay()->toDateString(),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('due_date');
});


test('admin can delete a task', function () {
    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->deleteJson("/api/projects/{$this->project->id}/tasks/{$task->id}")
        ->assertOk();

    $this->assertDatabaseMissing('tasks', [
        'id' => $task->id,
    ]);
});

test('regular project member cannot delete a task', function () {
    $employee = User::factory()->create();

    $this->organization->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    $this->project->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $task = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($employee)
        ->deleteJson("/api/projects/{$this->project->id}/tasks/{$task->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
    ]);
});


test('admin cannot update a task belonging to another project', function () {
    $otherProject = Project::factory()->create();

    $task = Task::factory()->create([
        'project_id' => $otherProject->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$task->id}", [
            'title' => 'Unauthorized Update',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('tasks', [
        'id' => $task->id,
        'title' => 'Unauthorized Update',
    ]);
});

test('admin cannot delete a task belonging to another project', function () {
    $otherProject = Project::factory()->create();

    $task = Task::factory()->create([
        'project_id' => $otherProject->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->deleteJson("/api/projects/{$this->project->id}/tasks/{$task->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
    ]);
});
