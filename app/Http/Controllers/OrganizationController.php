<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationRequest;
use App\Models\User;
use App\OrganizationService;

class OrganizationController extends Controller
{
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
}
