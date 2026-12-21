<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddOrganizationMemberRequest;
use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\UpdateOrganizationMemberRoleRequest;
use App\Http\Resources\OrganizationResource;
use App\Http\Resources\UserResource;
use App\Models\Organization;
use App\Models\User;
use App\Services\OrganizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrganizationController extends Controller
{

    public function index(Request $request){
        $user = $request->user();

        $organizations = $user->organizations()
            ->with('creator:id,name,email')
            ->latest()
            ->get();

        return response()->json([
            'organization' => OrganizationResource::collection($organizations)
        ]);
    }

    public function store(
        User $user,
        OrganizationService $service,
        StoreOrganizationRequest $request
    ){
        $user = $request->user();
        $validatedData = $request->validated();

        $organization = $service->createOrganization($user, $validatedData);

        return response()->json([
            'message' => 'Organization created successfully',
            'organization' => new OrganizationResource($organization)
        ], 201);
    }

    public function addMember(
        Organization $organization,
        OrganizationService $service, 
        AddOrganizationMemberRequest $request,

    ){
        Gate::authorize('manage-organization-members', $organization);
        
        $user = $service->addMember(
            $organization,
            $request->validated());

        return response()->json([
            'message' => 'Member added successfully',
            'member' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $request->validated()['role'],
            ],
        ], 201);
    }

    public function members(Organization $organization){
        Gate::authorize('view-organization-members', $organization);
        
        $users = $organization->users()->get();

        return response()->json([
            'members' => UserResource::collection($users)
        ]);
    }

    public function updateRole(
        UpdateOrganizationMemberRoleRequest $request,
        OrganizationService $service,
        Organization $organization,
        User $user){

        Gate::authorize('manage-organization-members', $organization);

        $validated = $request->validated();        

        $updatedEmployee = $service->updateRole($organization, $user, $validated['role']);

        return response()->json([
            'message' => 'Role changed Successfylly',
            'updated_employee_info' => new UserResource($updatedEmployee)
        ]);
    }

    public function removeMember(
        Request $request,
        Organization $organization,
        User $user,
        OrganizationService $service
    ){
        Gate::authorize('manage-organization-members', $organization);

        $service->removeMember($organization, $user, $request->user());

        return response()->json([
            'message' => 'Employee removed successfully'
        ]);
    }
}
