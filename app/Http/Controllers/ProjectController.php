<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Models\Organization;
use App\Models\User;
use App\ProjectService;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function store(
        ProjectService $service,
        Organization $organization,        
        StoreProjectRequest $request
    ){
        Gate::authorize('create-project', $organization);

        $validated = $request->validated();
        $user = $request->user();
        
        $project = $service->createProject(
            $user, 
            $organization,
            $validated
        );

        return response()->json([
            'message' => 'Project created successfully',
            'project' => $project
        ]);
    }
}
