<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddProjectMemberRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\ProjectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function index(
        Request $request,
        ProjectService $service,
        Organization $organization
    ){
        Gate::authorize('view-organization-project', $organization);
        $user = $request->user();

        $projects = $service->getOrganizationProject($user, $organization);

        return response()->json([
            'projects'=> $projects
        ]);
    }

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

    public function members(
        Project $project,
        ProjectService $service
    ) {
        Gate::authorize('view-project-members', $project);

        $members = $service->getProjectMembers($project);

        return response()->json([
            'members' => $members,
        ]);
    }

    public function addMember(
        AddProjectMemberRequest $request,
        ProjectService $service,
        Project $project
    ){
        Gate::authorize('manage-project-members', $project);

        $validated = $request->validated();

        $member = $service->addMember(
            $project,
            $validated['email']);

        return response()->json([
            'message' => 'Employee added',
            'member' => $member
        ],201);
    }
}
