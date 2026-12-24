<?php

namespace App\Http\Controllers\Api\V1;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\ClientProject;
use App\Http\Resources\ClientResource;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;


class ClientController extends Controller
{
  

    // Find client IDs using contact email

public function findClientIdByContactEmail(string $email)
{
    try {
        // Validate email format
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => false,
                'message' => 'A valid email parameter is required.',
                'data' => [],
            ], 422);
        }

        // Find contacts with the given email
        $contacts = ClientContact::where('email', $email)->get();

        if ($contacts->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No clients found for the given email.',
                'data' => [],
            ], 404);
        }

        // Get unique client IDs
        $clientIds = $contacts
            ->pluck('client_id')
            ->unique()
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Clients found successfully.',
            'data' => [
                'client_ids' => $clientIds,
            ],
        ], 200);

    } catch (\Throwable $e) {

        Log::error('Error finding clients by contact email', [
            'email' => $email,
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

public function indexWithFilters(Request $request)
{
    try {
        // Start client query
        $query = Client::query()->with('organization');

        // Get filters
        $filters = $request->input('filters', []);

        // Organization filter
        $organizationId = $request->input(
            'organization_id',
            $filters['organization_id'] ?? null
        );

        if (!empty($organizationId)) {
            $query->where('organization_id', $organizationId);
        }

        // Search by client name, email or phone
        $search = $request->input('search', $filters['search'] ?? null);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%')
                  ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        // Filter by status
        $status = $request->input('status', $filters['status'] ?? null);

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        // Normalize sorting input
        $sortInput = $request->input('sort', [
            'field' => $request->input('sortBy', 'created_at'),
            'direction' => $request->input('sortOrder', 'desc'),
        ]);

        $sortField = $sortInput['field']
            ?? $request->input('sortBy', 'created_at');

        $sortDirection = strtolower(
            $sortInput['direction']
            ?? $request->input('sortOrder', 'desc')
        );

        // Allow only valid database columns for sorting
        $allowedSortFields = [
            'id',
            'name',
            'email',
            'phone',
            'status',
            'created_at',
            'updated_at',
        ];

        if (!in_array($sortField, $allowedSortFields, true)) {
            $sortField = 'created_at';
        }

        if (!in_array($sortDirection, ['asc', 'desc'], true)) {
            $sortDirection = 'desc';
        }

        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $pageSize = (int) $request->input('pageSize', 10);

        $pageSize = max(1, min($pageSize, 100));

        $clients = $query->paginate($pageSize);

        // Format client response
        $formattedClients = ClientResource::collection(
            $clients->getCollection()
        )->resolve($request);

        return response()->json([
            'success' => true,
            'message' => 'Clients fetched successfully.',
            'data' => $formattedClients,

            'pagination' => [
                'page' => $clients->currentPage(),
                'limit' => $clients->perPage(),
                'total' => $clients->total(),
                'totalPages' => $clients->lastPage(),
                'hasPrev' => $clients->currentPage() > 1,
                'hasNext' => $clients->hasMorePages(),
                'prev_page' => $clients->currentPage() > 1
                    ? $clients->currentPage() - 1
                    : null,
                'next_page' => $clients->hasMorePages()
                    ? $clients->currentPage() + 1
                    : null,
            ],

            'filters' => [
                'organization_id' => $organizationId,
                'search' => $search,
                'status' => $status,
            ],

        ], 200);

    } catch (\Throwable $e) {

        Log::error('Error fetching filtered clients', [
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch clients.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => [],
        ], 500);
    }
}

    // Get all clients
  
public function index(Request $request)
{
    try {
        $perPage = $request->input('per_page', 10);
        $page = (int) $request->input('page', 1);
        $search = $request->input('search');
        $mode = $request->input('mode');
        $organizationId = $request->input('organization_id');

        // Base query
        $query = Client::with([
            'contacts',
            'projects',
            'organization',
        ]);

        // Filter by organization
        if (!empty($organizationId)) {
            $query->where('organization_id', $organizationId);
        }

        // Search filter
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%')
                  ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        // If fetching all clients
        if ($perPage === 'all') {

            $clients = $query->get();

            // MODE = 1 or MODE = 3: Custom response
            if ($mode == 1 || $mode == 3) {

                $clients = $clients->map(function ($client) use ($mode) {

                    $data = [
                        'client_name' => $client->name ?? '-',
                        'client_email' => $client->email ?? '-',
                        'client_phone' => $client->phone ?? '-',
                        'client_address' => $client->address ?? '-',
                        'website' => $client->website ?? '-',
                        'status' => $client->status,
                        'organization_name' => $client->organization?->name ?? '-',
                    ];

                    if ($mode == 3) {
                        $data['id'] = $client->id;
                    }

                    return $data;
                });
            }

        } else {

            // Pagination
            $perPage = max(1, min((int) $perPage, 100));

            $clients = $query->paginate(
                $perPage,
                ['*'],
                'page',
                max(1, $page)
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Clients fetched successfully.',
            'data' => $clients,
        ], 200);

    } catch (\Throwable $e) {

        Log::error('Error fetching clients', [
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch clients.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => [],
        ], 500);
    }
}
   
  public function store(Request $request)
{
    try {
        $data = $request->validate([
            'organization_id' => 'required|integer|exists:organizations,id',

            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('clients', 'name')
                    ->where(function ($query) use ($request) {
                        return $query->where(
                            'organization_id',
                            $request->organization_id
                        );
                    }),
            ],

            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'website' => 'nullable|string|max:255',
            'status' => 'sometimes|boolean',
        ]);

        $client = Client::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Client created successfully.',
            'data' => $client,
        ], 201);

    } catch (\Illuminate\Validation\ValidationException $e) {

        return response()->json([
            'success' => false,
            'message' => 'Validation failed.',
            'errors' => $e->errors(),
            'data' => null,
        ], 422);

    } catch (\Throwable $e) {

        Log::error('Error creating client', [
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to create client.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => null,
        ], 500);
    }
}

   public function show(int $id)
{
    try {
        $client = Client::with([
            'organization',
            'contacts',
            'projects',
        ])->find($id);

        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'Client not found.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Client fetched successfully.',
            'data' => $client,
        ], 200);

    } catch (\Throwable $e) {

        Log::error('Error fetching client', [
            'client_id' => $id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch client.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => null,
        ], 500);
    }
}

  public function update(Request $request, int $id)
{
    try {
        $client = Client::find($id);

        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'Client not found.',
                'data' => null,
            ], 404);
        }

        $data = $request->validate([
            'organization_id' => 'sometimes|integer|exists:organizations,id',

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('clients', 'name')
                    ->where(function ($query) use ($request, $client) {
                        $organizationId = $request->organization_id
                            ?? $client->organization_id;

                        return $query->where(
                            'organization_id',
                            $organizationId
                        );
                    })
                    ->ignore($client->id),
            ],

            'email' => 'sometimes|nullable|email|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
            'address' => 'sometimes|nullable|string',
            'website' => 'sometimes|nullable|string|max:255',
            'status' => 'sometimes|boolean',
        ]);

        $client->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Client updated successfully.',
            'data' => $client->fresh(),
        ], 200);

    } catch (\Illuminate\Validation\ValidationException $e) {

        return response()->json([
            'success' => false,
            'message' => 'Validation failed.',
            'errors' => $e->errors(),
            'data' => null,
        ], 422);

    } catch (\Throwable $e) {

        Log::error('Error updating client', [
            'client_id' => $id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to update client.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => null,
        ], 500);
    }
}

public function destroy(int $id)
{
    try {
        $client = Client::find($id);

        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'Client not found.',
                'data' => null,
            ], 404);
        }

        $client->delete();

        return response()->json([
            'success' => true,
            'message' => 'Client deleted successfully.',
            'data' => null,
        ], 200);

    } catch (\Throwable $e) {

        Log::error('Error deleting client', [
            'client_id' => $id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to delete client.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => null,
        ], 500);
    }
}

   
   // Fetch detailed client information

public function viewDetail(int $id)
{
    try {
        // Fetch client with its related organization, contacts and projects
        $client = Client::with([
            'organization',
            'contacts',
            'projects',
        ])->find($id);

        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'Client not found.',
                'data' => [
                    'client' => null,
                    'organization' => null,
                    'contacts' => [],
                    'projects' => [],
                ],
            ], 404);
        }

        // Calculate project statistics
        $projects = $client->projects;

        $totalProjects = $projects->count();

        $pendingProjects = $projects
            ->where('status', 'pending')
            ->count();

        $ongoingProjects = $projects
            ->where('status', 'ongoing')
            ->count();

        $completedProjects = $projects
            ->where('status', 'completed')
            ->count();

        $cancelledProjects = $projects
            ->where('status', 'cancelled')
            ->count();

        // Calculate total project budget
        $totalBudget = (float) $projects->sum('budget');

        // Build response
        $response = [
            'success' => true,
            'message' => 'Client details fetched successfully.',

            'data' => [
                'client' => [
                    'id' => $client->id,
                    'name' => $client->name,
                    'email' => $client->email,
                    'phone' => $client->phone,
                    'address' => $client->address,
                    'website' => $client->website,
                    'status' => $client->status,

                    // Organization details
                    'organization' => $client->organization ? [
                        'id' => $client->organization->id,
                        'name' => $client->organization->name,
                        'slug' => $client->organization->slug,
                    ] : null,

                    // Client contacts
                    'contacts' => $client->contacts->map(function ($contact) {
                        return [
                            'id' => $contact->id,
                            'name' => $contact->name,
                            'email' => $contact->email,
                            'phone' => $contact->phone,
                            'designation' => $contact->designation,
                            'is_primary' => $contact->is_primary,
                        ];
                    })->values(),
                    
                    // Client statistics
                    'statistics' => [
                        'total_projects' => $totalProjects,
                        'pending_projects' => $pendingProjects,
                        'ongoing_projects' => $ongoingProjects,
                        'completed_projects' => $completedProjects,
                        'cancelled_projects' => $cancelledProjects,
                        'total_budget' => round($totalBudget, 2),
                    ],
                ],

                // Project details
                'projects' => $projects->map(function ($project) {
                    return [
                        'id' => $project->id,
                        'name' => $project->name,
                        'description' => $project->description,
                        'status' => $project->status,
                        'budget' => $project->budget,
                        'start_date' => $project->start_date,
                        'end_date' => $project->end_date,
                    ];
                })->values(),
            ],

            'meta' => [
                'timestamp' => now()->toIso8601String(),
            ],
        ];

        return response()->json($response, 200);

    } catch (\Throwable $e) {

        Log::error('Error fetching client details', [
            'client_id' => $id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'An error occurred while fetching client details.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'data' => null  ,
        ], 500);
    }
}


// Fetch client with its organization and organization users

public function getClientUsersAndOrganizations(Request $request)
{
    try {
        $clientId = (int) $request->route('id');

        if ($clientId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Client ID is required.',
                'organization_users' => [],
                'organizations' => [],
            ], 422);
        }

        $client = Client::query()
            ->with('organization.users')
            ->where('id', $clientId)
            ->first();

        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'Client not found.',
                'organization_users' => [],
                'organizations' => [],
            ], 404);
        }

        $organizations = collect();

        if ($client->organization) {
            $organizations = collect([$client->organization]);
        }

        $search = trim((string) $request->get('search', ''));

        if ($search !== '') {
            $needle = mb_strtolower($search);

            $organizations = $organizations->filter(function ($org) use ($needle) {
                return str_contains(
                    mb_strtolower((string) $org->name),
                    $needle
                ) || str_contains(
                    mb_strtolower((string) $org->slug),
                    $needle
                );
            })->values();
        }

        $organizationUsers = $client->organization
            ? $client->organization->users
            : collect();

        return response()->json([
            'success' => true,
            'message' => 'Client users and organizations fetched successfully.',
            'organization_users' => $organizationUsers->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'membership_status' => $user->pivot->status,
                    'joined_at' => $user->pivot->joined_at,
                ];
            })->values(),

            'organizations' => $organizations->values(),
        ], 200);

    } catch (\Throwable $e) {

        Log::error('Error fetching client users and organizations', [
            'client_id' => $request->route('id'),
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch client users and organizations.',
            'error' => config('app.debug') ? $e->getMessage() : null,
            'organization_users' => [],
            'organizations' => [],
        ], 500);
    }
}


// Fetch client project completion efficiency

public function getClientEfficiency(int $id)
{
    try {
        // Find the client
        $client = Client::find($id);

        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'Client not found.',
                'data' => null,
            ], 404);
        }

        // Fetch all projects belonging to this client
        $projects = ClientProject::where('client_id', $id);

        // Calculate total projects
        $totalProjects = $projects->count();

        // Calculate completed projects
        $completedProjects = (clone $projects)
            ->where('status', 'completed')
            ->count();

        // Calculate efficiency percentage
        $efficiency = $totalProjects > 0
            ? round(($completedProjects / $totalProjects) * 100, 2)
            : 0;

        return response()->json([
            'success' => true,
            'message' => 'Client efficiency calculated successfully.',
            'data' => [
                'total_projects' => $totalProjects,
                'completed_projects' => $completedProjects,
                'efficiency_percentage' => $efficiency,
            ],
        ], 200);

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


