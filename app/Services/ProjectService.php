<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProjectService
{  
    public function __construct()
    {
    }

    public function createProject(
        User $user,
        Organization $organization,
        array $data
    ){
        return DB::transaction(function () use ($user, $organization, $data){
            
            $project = $organization->projects()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'],
                'created_by' => $user->id
            ]);

            $project->users()->attach($user->id,
            [
                'id' => (string) Str::uuid(),
                'joined_at' => now()
            ]);

            return $project;
        });
    }

    public function getOrganizationProject(
        User $user,
        Organization $organization
    ) {
        $role = $user->organizations()
            ->where('organizations.id', $organization->id)
            ->first()
            ->pivot->role;

        $query = $organization->projects()
            ->with([
                'organization:id,name',
                'creator:id,name,email',
            ]);

        if ($role === 'admin') {
            return $query->get();
        }

        return $query->whereHas('users', function ($query) use ($user) {
            $query->where('users.id', $user->id);
        })->get();
    }

    public function getProjectDetails(Project $project)
    {
        return $project->load([
            'organization:id,name,organization_email',
            'creator:id,name,email',
        ]);
    }

    public function getProjectMembers(Project $project){
        return $project->users()
            ->select('users.id', 'users.name', 'users.email')
            ->get();
    }

    public function addMember(
        Project $project,
        string $email
    ): User {
        return DB::transaction(function () use ($project, $email) {

            $targetUser = User::where('email', $email)->firstOrFail();

            $belongsToOrganization = $project->organization->users()
                ->where('users.id', $targetUser->id)
                ->exists();

            if (!$belongsToOrganization) {
                throw ValidationException::withMessages([
                    'email' => ['This user does not belong to the project organization.'],
                ]);
            }

            $alreadyMember = $project->users()
                ->where('users.id', $targetUser->id)
                ->exists();

            if ($alreadyMember) {
                throw ValidationException::withMessages([
                    'email' => ['This user is already assigned to the project.'],
                ]);
            }

            $project->users()->attach($targetUser->id, [
                'id' => (string) Str::uuid(),
                'joined_at' => now(),
            ]);

            return $targetUser;
        });    
    }

    public function addMultipleMembers(Project $project, array $userIds)
    {
        return DB::transaction(function () use ($project, $userIds) {
        
            $organizationMemberIds = $project->organization
                ->users()
                ->whereIn('users.id', $userIds)
                ->pluck('users.id')
                ->toArray();

            if (count($organizationMemberIds) !== count($userIds)) {
                throw ValidationException::withMessages([
                    'users' => ['One or more users do not belong to this organization.'],
                ]);
            }

            $existingMemberIds = $project->users()
                ->whereIn('users.id', $userIds)
                ->pluck('users.id')
                ->toArray();

            $newMemberIds = array_diff($userIds, $existingMemberIds);

            $members = [];

            foreach ($newMemberIds as $userId) {
                $members[$userId] = [
                    'id' => (string) Str::uuid(),
                    'joined_at' => now(),
                ];
            }

            if (!empty($members)) {
                $project->users()->attach($members);
            }

            return $project->users()
                ->whereIn('users.id', $userIds)
                ->get(['users.id', 'users.name', 'users.email']);
        });
    }


    public function removeMember(
        Project $project,
        string $email,
        User $actor
    ){
        return DB::transaction(function () use ($project, $email, $actor){
            $targetUser = User::where('email', $email)->firstOrFail();

            $belongsToOrganization = $project->organization->users()
                ->where('users.id', $targetUser->id)
                ->exists();

            $belongsToProject = $project->users()
                ->where('users.id', $targetUser->id)
                ->exists();

            if (!$belongsToOrganization) {
                throw ValidationException::withMessages([
                    'email' => ['This user does not belong to the project organization.'],
                ]);
            }

            if (!$belongsToProject) {
                throw ValidationException::withMessages([
                    'email' => ['This user does not belong to the project.'],
                ]);
            }

            if($actor->id === $targetUser->id){
                throw ValidationException::withMessages([
                    'user' => ['You can not delete yourself from the project'],
                ]);
            }

            if ($project->created_by === $targetUser->id) {
                throw ValidationException::withMessages([
                    'user' => ['You cannot remove the project creator.'],
                ]);
            }

            $project->users()->detach($targetUser->id);

            return $targetUser;
        });
    }

    public function updateProject(Project $project, array $data){
        return DB::transaction(function () use ($project, $data) {

            $project->update($data);

            return $project->fresh([
                'organization:id,name',
                'creator:id,name,email',
            ]);
        });
    } 

    public function deleteProject(Project $project): bool{
        return DB::transaction(function () use ($project) {
            return $project->delete();
        });
    }
}
