<?php

use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Organization;

test('authenticated user can create an organization', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/organization/create', [
            'name' => 'JH Solutions',
            'organization_email' => 'jh@example.com',
        ]);

    $response->assertCreated()
        ->assertJsonPath('organization.name', 'JH Solutions');

    $this->assertDatabaseHas('organizations', [
        'name' => 'JH Solutions',
        'created_by' => $user->id,
    ]);
});

test('organization creator automatically becomes an admin member', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/organization/create', [
            'name' => 'JH Solutions',
            'organization_email' => 'jh@example.com',
        ]);

    $organization = Organization::where('organization_email', 'jh@example.com')->firstOrFail();

    $this->assertDatabaseHas('organization_user', [
        'organization_id' => $organization->id,
        'user_id' => $user->id,
        'role' => 'admin',
    ]);
});

test('user can only see organizations they belong to', function () {
    $user = User::factory()->create();
    $anotherUser = User::factory()->create();

    $organization = Organization::factory()->create([
        'created_by' => $anotherUser->id,
    ]);

    $this->actingAs($user)
        ->getJson('/api/organizations')
        ->assertOk()
        ->assertJsonCount(0, 'organizations');
});

test('organization admin can add a member', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();

    $organization = Organization::factory()->create([
        'created_by' => $admin->id,
    ]);

    $organization->users()->attach($admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $response = $this->actingAs($admin)
        ->postJson("/api/organizations/{$organization->id}/members", [
            'email' => $member->email,
            'role' => 'employee',
        ]);

    $response->assertCreated();

    $this->assertDatabaseHas('organization_user', [
        'organization_id' => $organization->id,
        'user_id' => $member->id,
        'role' => 'employee',
    ]);
});

test('non-admin organization member cannot add another member', function () {
    $manager = User::factory()->create();
    $newMember = User::factory()->create();

    $organization = Organization::factory()->create();

    $organization->users()->attach($manager->id, [
        'id' => (string) Str::uuid(),
        'role' => 'manager',
        'joined_at' => now(),
    ]);

    $this->actingAs($manager)
        ->postJson("/api/organizations/{$organization->id}/members", [
            'email' => $newMember->email,
            'role' => 'employee',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('organization_user', [
        'organization_id' => $organization->id,
        'user_id' => $newMember->id,
    ]);
});

test('organization admin cannot add an existing member again', function () {
    $admin = User::factory()->create();

    $organization = Organization::factory()->create();

    $organization->users()->attach($admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $this->actingAs($admin)
        ->postJson("/api/organizations/{$organization->id}/members", [
            'email' => $admin->email,
            'role' => 'employee',
        ])
        ->assertUnprocessable();
});

test('organization admin can update a member role', function () {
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

    $this->actingAs($admin)
        ->patchJson("/api/organizations/{$organization->id}/members/{$employee->id}", [
            'role' => 'manager',
        ])
        ->assertOk();

    $this->assertDatabaseHas('organization_user', [
        'organization_id' => $organization->id,
        'user_id' => $employee->id,
        'role' => 'manager',
    ]);
});

test('organization admin cannot change another admin role', function () {
    $admin = User::factory()->create();
    $anotherAdmin = User::factory()->create();

    $organization = Organization::factory()->create();

    foreach ([$admin, $anotherAdmin] as $user) {
        $organization->users()->attach($user->id, [
            'id' => (string) Str::uuid(),
            'role' => 'admin',
            'joined_at' => now(),
        ]);
    }

    $this->actingAs($admin)
        ->patchJson("/api/organizations/{$organization->id}/members/{$anotherAdmin->id}", [
            'role' => 'employee',
        ])
        ->assertUnprocessable();
});

test('organization admin can remove a member', function () {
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

    $this->actingAs($admin)
        ->deleteJson("/api/organizations/{$organization->id}/members/{$employee->id}")
        ->assertOk();

    $this->assertDatabaseMissing('organization_user', [
        'organization_id' => $organization->id,
        'user_id' => $employee->id,
    ]);
});

test('organization admin cannot remove themselves', function () {
    $admin = User::factory()->create();

    $organization = Organization::factory()->create();

    $organization->users()->attach($admin->id, [
        'id' => (string) Str::uuid(),
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $this->actingAs($admin)
        ->deleteJson("/api/organizations/{$organization->id}/members/{$admin->id}")
        ->assertUnprocessable();

    $this->assertDatabaseHas('organization_user', [
        'organization_id' => $organization->id,
        'user_id' => $admin->id,
        'role' => 'admin',
    ]);
});