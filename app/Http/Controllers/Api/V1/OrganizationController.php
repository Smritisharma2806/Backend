<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\UpdateOrganizationRequest;
use App\Http\Resources\OrganizationResource;
use App\Services\OrganizationService;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    protected $organizationService;

    public function __construct(OrganizationService $organizationService)
    {
        $this->organizationService = $organizationService;
    }

    // Get all organizations belonging to logged-in user
    public function index(Request $request)
    {
        $organizations = $this->organizationService
            ->getOrganizationsForUser($request->user());

        return OrganizationResource::collection($organizations);
    }

    // Create organization
    public function store(StoreOrganizationRequest $request)
    {
        $organization = $this->organizationService->createForUser(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Organization created successfully',
            'data' => new OrganizationResource($organization),
        ], 201);
    }

    // Get one organization
    public function show(Request $request, int $id)
    {
        $organization = $this->organizationService
            ->getOrganizationForUser($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => 'Organization fetched successfully',
            'data' => new OrganizationResource($organization),
        ]);
    }

    // Update organization
    public function update(UpdateOrganizationRequest $request, int $id)
    {
        $organization = $this->organizationService->updateOrganization(
            $request->user(),
            $id,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Organization updated successfully',
            'data' => new OrganizationResource($organization),
        ]);
    }

    // Delete organization
    public function destroy(Request $request, int $id)
    {
        $this->organizationService->deleteOrganization(
            $request->user(),
            $id
        );

        return response()->json([
            'success' => true,
            'message' => 'Organization deleted successfully',
        ]);
    }
}
