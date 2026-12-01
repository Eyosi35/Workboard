<?php

namespace App;

use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


class ProjectService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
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
    ){
        $role = $user->organizations()
            ->where('organizations.id', $organization->id)
            ->first()
            ->pivot->role;

        if ($role === 'admin') {
            return $organization->projects()->get();
        }

        return $organization->projects()
            ->whereHas('users', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })->get();
        }
}
