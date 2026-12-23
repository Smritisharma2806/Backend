<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientProjectRequest;
use App\Http\Requests\UpdateClientProjectRequest;
use App\Http\Resources\ClientProjectResource;
use App\Services\ClientProjectService;
use Illuminate\Http\Request;

class ClientProjectController extends Controller
{
    protected $clientProjectService;

    public function __construct(ClientProjectService $clientProjectService)
    {
        $this->clientProjectService = $clientProjectService;
    }

    // Fetch all projects
    public function index(Request $request)
{
    $projects = $this->clientProjectService->getAllProjects(
        $request->only(['client_id', 'search', 'status', 'sort'])
    );

    return ClientProjectResource::collection($projects);
}
    // Create a project
    public function store(StoreClientProjectRequest $request)
    {
        $project = $this->clientProjectService->createProject(
            $request->validated()
        );

        return response()->json([
            'message' => 'Project created successfully',
            'data' => new ClientProjectResource($project->load('client'))
        ], 201);
    }

    // Fetch a single project
    public function show(int $id)
    {
        $project = $this->clientProjectService->getProjectById($id);

        return new ClientProjectResource($project);
    }

    // Update a project
    public function update(UpdateClientProjectRequest $request, int $id)
    {
        $project = $this->clientProjectService->updateProject(
            $id,
            $request->validated()
        );

        return response()->json([
            'message' => 'Project updated successfully',
            'data' => new ClientProjectResource($project)
        ]);
    }

    // Delete a project
    public function destroy(int $id)
    {
        $this->clientProjectService->deleteProject($id);

        return response()->json([
            'message' => 'Project deleted successfully'
        ]);
    }
}