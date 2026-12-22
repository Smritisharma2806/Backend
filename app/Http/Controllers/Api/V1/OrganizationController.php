<?php

namespace App\Http\Controllers\Api\V1;
   

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Resources\OrganizationResource;
use App\Services\OrganizationService;
use Illuminate\Support\Facades\Auth;

class OrganizationController extends Controller
{
    public function store(
        StoreOrganizationRequest $request,
        OrganizationService $organizationService
    ) {
        // Get the authenticated user
        $user = Auth::guard('sanctum')->user();

        // Create organization
        $organization = $organizationService->createForUser(
            $user,
            $request->validated()
        );

        // Return API response
        return (new OrganizationResource($organization))
            ->response()
            ->setStatusCode(201);
    }
}