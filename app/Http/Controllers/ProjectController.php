<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddMultipleProjectMembersRequest;
use App\Http\Requests\AddProjectMemberRequest;
use App\Http\Requests\RemoveProjectMember;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Organization;
use App\Models\Project;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\UserResource;
use App\Services\ProjectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function index(
    Request $request,
    ProjectService $service,
    Organization $organization
    ) {
        Gate::authorize('view-organization-projects', $organization);

        $user = $request->user();

        $projects = $service->getOrganizationProject($user, $organization);

        return ProjectResource::collection($projects);
    }

    public function show(
        Project $project,
        ProjectService $service
    ) {
        Gate::authorize('access-project', $project);

        $project = $service->getProjectDetails($project);

        return response()->json([
            'project' => new ProjectResource($project)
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
            'project' => new ProjectResource($project)
        ], 201);
    }

    public function projectMembers(
        Project $project,
        ProjectService $service
    ) {
        Gate::authorize('access-project', $project);

        $members = $service->getProjectMembers($project);

        return response()->json([
            'members' => UserResource::collection($members),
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
            'member' => new UserResource($member)
        ],201);
    }

    public function addMultipleMembers(
        AddMultipleProjectMembersRequest $request,
        Project $project,
        ProjectService $service
    ) {
        Gate::authorize('manage-project-members', $project);

        $members = $service->addMultipleMembers(
            $project,
            $request->validated('users')
        );

        return response()->json([
            'message' => 'Project members added successfully',
            'members' => $members,
        ], 201);
    }

    public function removeMember(
        RemoveProjectMember $request,
        ProjectService $service,
        Project $project
    ){
        Gate::authorize('manage-project-members', $project);
        $validated = $request->validated();

        $actor = $request->user();
        $targetUser = $service->removeMember(
            $project,
            $validated['email'],
            $actor
        );

        return response()->json([
            'message' => 'Member deleted from the project',
            'member' => $targetUser
        ]);
    }

    public function updateProject(
        UpdateProjectRequest $request, 
        Project $project,
        ProjectService $service
        ){
            Gate::authorize('update-project', $project);

            $validated = $request->validated();
            $updatedProject = $service->updateProject($project, $validated);

            return response()->json([
                'message' => 'Project updated successfully',
                'project' =>  new ProjectResource($updatedProject->fresh())
            ]);
    }

    public function destroy(
    Project $project,
    ProjectService $service
    ) {
        Gate::authorize('delete-project', $project);

        $service->deleteProject($project);

        return response()->json([
            'message' => 'Project deleted successfully'
        ]);
    }
}
