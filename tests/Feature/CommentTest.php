
<?php

use App\Models\Comment;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Task;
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
    ]);
});

test('project member can view task comments', function () {
    $comment = $this->task->comments()->create([
        'user_id' => $this->employee->id,
        'body' => 'This is a test comment.',
    ]);

    $this->actingAs($this->employee)
        ->getJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments")
        ->assertOk()
        ->assertJsonFragment([
            'id' => $comment->id,
            'body' => 'This is a test comment.',
        ]);
});

test('project member can create a comment', function () {
    $this->actingAs($this->employee)
        ->postJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments", [
            'body' => 'This is my comment.',
        ])
        ->assertCreated()
        ->assertJsonFragment([
            'body' => 'This is my comment.',
            'user_id' => $this->employee->id,
        ]);

    $this->assertDatabaseHas('comments', [
        'task_id' => $this->task->id,
        'user_id' => $this->employee->id,
        'body' => 'This is my comment.',
    ]);
});

test('creating a comment requires a body', function () {
    $this->actingAs($this->employee)
        ->postJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    expect($this->task->comments()->count())->toBe(0);
});

test('comment body cannot exceed 5000 characters', function () {
    $this->actingAs($this->employee)
        ->postJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments", [
            'body' => str_repeat('a', 5001),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    expect($this->task->comments()->count())->toBe(0);
});

test('comment author can update their comment', function () {
    $comment = $this->task->comments()->create([
        'user_id' => $this->employee->id,
        'body' => 'Original comment.',
    ]);

    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments/{$comment->id}", [
            'body' => 'Updated comment.',
        ])
        ->assertOk()
        ->assertJsonFragment([
            'body' => 'Updated comment.',
        ]);

    $this->assertDatabaseHas('comments', [
        'id' => $comment->id,
        'body' => 'Updated comment.',
    ]);
});

test('user cannot update another users comment', function () {
    $comment = $this->task->comments()->create([
        'user_id' => $this->admin->id,
        'body' => 'Admin comment.',
    ]);

    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments/{$comment->id}", [
            'body' => 'Trying to edit someone else comment.',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('comment');

    expect($comment->fresh()->body)->toBe('Admin comment.');
});

test('updating a comment requires a body', function () {
    $comment = $this->task->comments()->create([
        'user_id' => $this->employee->id,
        'body' => 'Original comment.',
    ]);

    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments/{$comment->id}", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    expect($comment->fresh()->body)->toBe('Original comment.');
});

test('comment author can delete their comment', function () {
    $comment = $this->task->comments()->create([
        'user_id' => $this->employee->id,
        'body' => 'Comment to delete.',
    ]);

    $this->actingAs($this->employee)
        ->deleteJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments/{$comment->id}")
        ->assertOk()
        ->assertJsonFragment([
            'message' => 'Comment deleted successfully',
        ]);

    $this->assertDatabaseMissing('comments', [
        'id' => $comment->id,
    ]);
});

test('user cannot delete another users comment', function () {
    $comment = $this->task->comments()->create([
        'user_id' => $this->admin->id,
        'body' => 'Admin comment.',
    ]);

    $this->actingAs($this->employee)
        ->deleteJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments/{$comment->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('comment');

    $this->assertDatabaseHas('comments', [
        'id' => $comment->id,
    ]);
});

test('user cannot update a comment belonging to another task', function () {
    $anotherTask = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
    ]);

    $comment = $anotherTask->comments()->create([
        'user_id' => $this->employee->id,
        'body' => 'Comment on another task.',
    ]);

    $this->actingAs($this->employee)
        ->patchJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments/{$comment->id}", [
            'body' => 'Trying to move this comment.',
        ])
        ->assertNotFound();

    expect($comment->fresh()->body)->toBe('Comment on another task.');
});

test('user cannot delete a comment belonging to another task', function () {
    $anotherTask = Task::factory()->create([
        'project_id' => $this->project->id,
        'created_by' => $this->admin->id,
    ]);

    $comment = $anotherTask->comments()->create([
        'user_id' => $this->employee->id,
        'body' => 'Comment on another task.',
    ]);

    $this->actingAs($this->employee)
        ->deleteJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments/{$comment->id}")
        ->assertNotFound();

    $this->assertDatabaseHas('comments', [
        'id' => $comment->id,
    ]);
});

test('non project member cannot view task comments', function () {
    $outsider = User::factory()->create();

    $this->actingAs($outsider)
        ->getJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments")
        ->assertForbidden();
});

test('non project member cannot create a comment', function () {
    $outsider = User::factory()->create();

    $this->actingAs($outsider)
        ->postJson("/api/projects/{$this->project->id}/tasks/{$this->task->id}/comments", [
            'body' => 'Unauthorized comment.',
        ])
        ->assertForbidden();

    expect($this->task->comments()->count())->toBe(0);
});
