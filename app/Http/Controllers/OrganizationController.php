<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddOrganizationMemberRequest;
use App\Http\Requests\StoreOrganizationRequest;
use App\Models\Organization;
use App\Models\User;
use App\OrganizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrganizationController extends Controller
{

    public function index(Request $request){
        $user = $request->user();

        $organization = $user->organizations()->get();
        return response()->json([
            'organization' => $organization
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
            'organization' => $organization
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
}
