<?php

use App\Models\User;
use App\Models\Organization;
use App\Models\Project;
use Illuminate\Support\Str;

test('organization admin can create a project', function () {
    $admin = User::factory()->create();

    $organization = Organization::factory()->create();

    $organization->users()->attach($admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $response = $this->actingAs($admin)
        ->postJson("/api/organizations/{$organization->id}/projects", [
            'name' => 'Inventory API',
            'description' => 'Inventory management system',
            'status' => 'not_started',
        ]);

    $response->assertCreated()
    ->assertJsonPath('project.name', 'Inventory API');
    
    $this->assertDatabaseHas('projects', [
        'organization_id' => $organization->id,
        'created_by' => $admin->id,
        'name' => 'Inventory API',
    ]);
});

test('project creator automatically becomes a project member', function () {
    $admin = User::factory()->create();

    $organization = Organization::factory()->create();

    $organization->users()->attach($admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $this->actingAs($admin)
        ->postJson("/api/organizations/{$organization->id}/projects", [
            'name' => 'Inventory API',
            'status' => 'not_started',
        ]);

    $project = Project::where('name', 'Inventory API')->firstOrFail();

    $this->assertDatabaseHas('project_user', [
        'project_id' => $project->id,
        'user_id' => $admin->id,
    ]);
});

test('regular organization employee cannot create a project', function () {
    $employee = User::factory()->create();

    $organization = Organization::factory()->create();

    $organization->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    $this->actingAs($employee)
        ->postJson("/api/organizations/{$organization->id}/projects", [
            'name' => 'Unauthorized Project',
            'status' => 'not_started',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('projects', [
        'name' => 'Unauthorized Project',
    ]);
});

test('project creator can add an organization member to a project', function () {
    $admin = User::factory()->create();
    $employee = User::factory()->create();
    $organization = Organization::factory()->create();

    $organization->users()->attach($admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $organization->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'role' => 'employee',
        'joined_at' => now(),
    ]);

    $project = Project::factory()->create([
        'organization_id' => $organization->id,
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)
        ->postJson("/api/projects/{$project->id}/member", [
            'email' => $employee->email,
        ]);

    $response->assertCreated();

    $this->assertDatabaseHas('project_user', [
        'project_id' => $project->id,
        'user_id' => $employee->id,
    ]);
});

test('cannot add a user who does not belong to the organization', function () {
    $admin = User::factory()->create();
    $outsider = User::factory()->create();
    $organization = Organization::factory()->create();

    $organization->users()->attach($admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $project = Project::factory()->create([
        'organization_id' => $organization->id,
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->postJson("/api/projects/{$project->id}/member", [
            'email' => $outsider->email,
        ])
        ->assertUnprocessable();
});

test('non-member cannot access a project', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    $creator = User::factory()->create();

    $organization->users()->attach($creator->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $project = Project::factory()->create([
        'organization_id' => $organization->id,
        'created_by' => $creator->id,
    ]);

    $this->actingAs($user)
        ->getJson("/api/projects/{$project->id}")
        ->assertForbidden();
});


test('project creator can update a project', function () {
    $admin = User::factory()->create();
    $organization = Organization::factory()->create();

    $organization->users()->attach($admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $project = Project::factory()->create([
        'organization_id' => $organization->id,
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->patchJson("/api/projects/{$project->id}", [
            'name' => 'Updated Project',
            'status' => 'in_progress',
        ])
        ->assertOk();

    $this->assertDatabaseHas('projects', [
        'id' => $project->id,
        'name' => 'Updated Project',
        'status' => 'in_progress',
    ]);
});

test('project creator can delete a project', function () {
    $admin = User::factory()->create();
    $organization = Organization::factory()->create();

    $organization->users()->attach($admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $project = Project::factory()->create([
        'organization_id' => $organization->id,
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->deleteJson("/api/projects/{$project->id}")
        ->assertOk();

    $this->assertDatabaseMissing('projects', [
        'id' => $project->id,
    ]);
});

test('regular project member cannot delete a project', function () {
    $creator = User::factory()->create();
    $employee = User::factory()->create();
    $organization = Organization::factory()->create();

    $organization->users()->attach($creator->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $project = Project::factory()->create([
        'organization_id' => $organization->id,
        'created_by' => $creator->id,
    ]);

    $project->users()->attach($employee->id, [
        'id' => (string) Str::uuid(),
        'joined_at' => now(),
    ]);

    $this->actingAs($employee)
        ->deleteJson("/api/projects/{$project->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('projects', [
        'id' => $project->id,
    ]);
});