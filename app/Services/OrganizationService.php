<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrganizationService
{  
    public function __construct()
    {
       
    }

    public function createOrganization(User $user, array $data){
        return DB::transaction(function () use ($user, $data){
            
            $organization =Organization::create([
                'name' => $data['name'],
                'organization_email' => $data['organization_email'],
                'created_by' => $user->id,
            ]);

            $organization->users()->attach($user->id, [
                'id' => (string) Str::uuid(),
                'role' => 'admin',
                'joined_at' => now(),
            ]);

            return $organization;
        });
    }

    public function addMember(Organization $organization, array $data ){
        return DB::transaction(function () use($data, $organization ){

            $user = User::where('email', $data['email'])->firstOrFail();

            $alreadyMember = $organization->users()
                ->where('users.id', $user->id)
                ->exists();

            if ($alreadyMember) {
                throw ValidationException::withMessages([
                    'email' => ['This user is already a member of this organization.'],
                ]);
            }

            $organization->users()->attach($user->id, [
                'id' => (string) Str::uuid(),
                'role' => $data['role'],
                'joined_at' => now(),
            ]);

            return $user;
        });
    }

    public function updateRole(
        Organization $organization,
        User $user,
        string $role 
    ){
        $membership = $organization->users()
            ->where('users.id', $user->id)
            ->first();
        
        if(!$membership){
            throw ValidationException::withMessages([
                'message' => 'employee does not exits'
            ]);
        }


        if ($membership->pivot->role === 'admin') {
            throw ValidationException::withMessages([
                'role' => ['An organization admin cannot be demoted through this endpoint.'],
            ]);
        }

        $organization->users()->updateExistingPivot($user->id, [
            'role' => $role,
        ]);

        return $organization;
    }

    public function removeMember(Organization $organization, User $user, User $actor){

        $membership = $organization->users()
            ->where('users.id', $user->id)
            ->first();
        
        if ($user->id === $actor->id) {
            throw ValidationException::withMessages([
                'user' => ['You cannot remove yourself from this organization.'],
            ]);
        }

        if(!$membership){
            throw ValidationException::withMessages([
                'message' => 'Employee does not exits'
            ]);
        }

        if ($membership->pivot->role === 'admin') {
            throw ValidationException::withMessages([
                'role' => ['An organization admin cannot be deleted through this endpoint.'],
            ]);
        }

        $organization->users()->detach($user->id);

       return $membership;
    }
}
