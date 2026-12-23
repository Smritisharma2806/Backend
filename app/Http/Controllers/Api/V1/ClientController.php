<?php

namespace App\Http\Controllers\Api\V1;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Services\ClientService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\ClientProjectResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;


class ClientController extends Controller
{
    protected $clientService;

    public function __construct(ClientService $clientService)
    {
        $this->clientService = $clientService;
    }




    // Find client IDs using contact email
public function findClientIdByContactEmail(Request $request)
{
    // Validate email
    $validator = Validator::make(
        $request->all(),
        [
            'email' => ['required', 'email'],
        ]
    );

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed.',
            'errors' => $validator->errors(),
            'data' => [],
        ], 422);
    }

    try {
        $clientIds = $this->clientService->getClientIdsByContactEmail(
            $request->input('email')
        );

        if ($clientIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No clients found for the given email.',
                'data' => [],
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Clients found successfully.',
            'data' => [
                'client_ids' => $clientIds,
            ],
        ], 200);

    } catch (\Throwable $e) {

        Log::error('Error finding clients by contact email', [
            'email' => $request->input('email'),
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to find clients.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => [],
        ], 500);
    }
}



    // Get all clients
  
public function index(Request $request)
{
    // Get only the supported filter parameters
    $filters = $request->only([
        'organization_id',
        'search',
        'status',
        'sort',
        'page',
        'pageSize',
    ]);

    // Fetch filtered and paginated clients
    $clients = $this->clientService->getAllClients($filters);

    // Format client records using ClientResource
    $formattedClients = ClientResource::collection(
        $clients->getCollection()
    );

    return response()->json([
        'success' => true,
        'message' => 'Clients fetched successfully',

        'data' => $formattedClients,

        'pagination' => [
            'page' => $clients->currentPage(),
            'limit' => $clients->perPage(),
            'total' => $clients->total(),
            'totalPages' => $clients->lastPage(),
            'hasPrev' => $clients->previousPageUrl() !== null,
            'hasNext' => $clients->nextPageUrl() !== null,
            'prev_page' => $clients->currentPage() > 1
                ? $clients->currentPage() - 1
                : null,
            'next_page' => $clients->hasMorePages()
                ? $clients->currentPage() + 1
                : null,
        ],

        'filters' => [
            'organization_id' => $filters['organization_id'] ?? null,
            'search' => $filters['search'] ?? null,
            'status' => $filters['status'] ?? null,
            'sort' => $filters['sort'] ?? 'latest',
        ],
    ]);
}


    // Create a client
    public function store(StoreClientRequest $request)
    {
        $client = $this->clientService->createClient(
            $request->validated()
        );

        return response()->json([
            'message' => 'Client created successfully',
            'data' => new ClientResource($client)
        ], 201);
    }

    // Get a single client
    public function show(int $id)
    {
        $client = $this->clientService->getClientById($id);

        return new ClientResource($client);
    }

    // Update a client
    public function update(UpdateClientRequest $request, int $id)
    {
        $client = $this->clientService->updateClient(
            $id,
            $request->validated()
        );

        return response()->json([
            'message' => 'Client updated successfully',
            'data' => new ClientResource($client)
        ]);
    }

    // Delete a client
    public function destroy(int $id)
    {
        $this->clientService->deleteClient($id);

        return response()->json([
            'message' => 'Client deleted successfully'
        ]);
    }

   
   // Fetch detailed client information
public function viewDetail(int $id)
{
    try {
        $client = $this->clientService->getClientDetails($id);

        $projects = $client->projects;

        $statistics = [
            'total_projects' => $projects->count(),

            'pending_projects' => $projects->where('status', 'pending')->count(),

            'ongoing_projects' => $projects->where('status', 'ongoing')->count(),

            'completed_projects' => $projects->where('status', 'completed')->count(),

            'cancelled_projects' => $projects->where('status', 'cancelled')->count(),

            'total_budget' => $projects->sum('budget'),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Client details fetched successfully.',
            'data' => [
                'client' => new ClientResource($client),
                'projects' => ClientProjectResource::collection($projects),
                'statistics' => $statistics,
            ],
        ], 200);

    } catch (ModelNotFoundException $e) {

        return response()->json([
            'success' => false,
            'message' => 'Client not found.',
            'data' => null,
        ], 404);

    } catch (\Throwable $e) {

        Log::error('Error fetching client details', [
            'client_id' => $id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch client details.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => null,
        ], 500);
    }
}

// Fetch client with its organization and organization users
public function getClientUsersAndOrganizations(int $id)
{
    try {
        $client = $this->clientService
            ->getClientWithUsersAndOrganization($id);

        return response()->json([
            'success' => true,
            'message' => 'Client and organization users fetched successfully.',
            'data' => [
                'client' => new ClientResource($client),

                'organization_users' => $client->organization->users->map(function ($user) {
                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'membership_status' => $user->pivot->status,
                        'joined_at' => $user->pivot->joined_at,
                    ];
                }),
            ],
        ], 200);

    } catch (ModelNotFoundException $e) {

        return response()->json([
            'success' => false,
            'message' => 'Client not found.',
            'data' => null,
        ], 404);

    } catch (\Throwable $e) {

        Log::error('Error fetching client organization users', [
            'client_id' => $id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch client organization users.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => null,
        ], 500);
    }
}

// Fetch client project completion efficiency
public function getClientEfficiency(int $id)
{
    try {
        // First verify that the client exists
        $this->clientService->getClientById($id);

        // Calculate project efficiency
        $efficiency = $this->clientService->calculateEfficiency($id);

        return response()->json([
            'success' => true,
            'message' => 'Client efficiency calculated successfully.',
            'data' => $efficiency,
        ], 200);

    } catch (ModelNotFoundException $e) {

        return response()->json([
            'success' => false,
            'message' => 'Client not found.',
            'data' => null,
        ], 404);

    } catch (\Throwable $e) {

        Log::error('Error calculating client efficiency', [
            'client_id' => $id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to calculate client efficiency.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => null,
        ], 500);
    }
}
}

