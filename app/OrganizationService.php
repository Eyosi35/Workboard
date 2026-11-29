<?php

namespace App;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
}
