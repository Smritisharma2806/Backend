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
use App\Services\OrganizationService;

class ClientController extends Controller
{
    // Find client IDs using contact email

    public function findClientIdByContactEmail(Request $request, string $email)
    {
        try {
            $user = $request->user();
            $email = trim(strtolower($email));

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return response()->json([
                    'success' => false,
                    'message' => 'A valid email parameter is required.',
                    'data' => [],
                ], 422);
            }

            $clientIds = Client::query()
                ->whereHas('contacts', function ($query) use ($email) {
                    $query->whereRaw('LOWER(email) = ?', [$email]);
                })
                ->whereHas('organization.users', function ($query) use ($user) {
                    $query->where('users.id', $user->id)
                        ->where('organization_users.status', 'active');
                })
                ->pluck('id')
                ->unique()
                ->values();

            if ($clientIds->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No accessible clients found for the given email.',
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
                'email' => $email ?? null,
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

    // Get clients with filters, sorting and pagination

    public function indexWithFilters(
        Request $request,
        OrganizationService $organizationService
    ) {
        try {
            $user = $request->user();

            $request->validate([
                'organization_id' => 'sometimes|nullable|integer|exists:organizations,id',
                'filters' => 'sometimes|array',
                'filters.organization_id' => 'sometimes|nullable|integer|exists:organizations,id',
                'filters.search' => 'sometimes|nullable|string|max:255',
                'filters.status' => 'sometimes|nullable|boolean',
                'search' => 'sometimes|nullable|string|max:255',
                'status' => 'sometimes|nullable|boolean',
                'sort' => 'sometimes|array',
                'sort.field' => 'sometimes|string',
                'sort.direction' => 'sometimes|in:asc,desc',
                'sortBy' => 'sometimes|string',
                'sortOrder' => 'sometimes|in:asc,desc',
                'pageSize' => 'sometimes|integer|min:1|max:100',
            ]);

            $filters = $request->input('filters', []);

            $organizationId = $request->input('organization_id')
                ?? ($filters['organization_id'] ?? null);

            if (!empty($organizationId)) {
                $isMember = $organizationService->belongsToActiveOrganization(
                    $user,
                    (int) $organizationId
                );

                if (!$isMember) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You are not authorized to access this organization.',
                        'data' => null,
                    ], 403);
                }
            }

            $query = Client::query()
                ->with('organization')
                ->whereHas('organization.users', function ($q) use ($user) {
                    $q->where('users.id', $user->id)
                        ->where('organization_users.status', 'active');
                });

            if (!empty($organizationId)) {
                $query->where('organization_id', $organizationId);
            }

            $search = $request->input(
                'search',
                $filters['search'] ?? null
            );

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('phone', 'like', '%' . $search . '%');
                });
            }

            $status = $request->input(
                'status',
                $filters['status'] ?? null
            );

            if ($status !== null && $status !== '') {
                $query->where('status', $status);
            }

            $sortInput = $request->input('sort', []);

            $sortField = $sortInput['field']
                ?? $request->input('sortBy', 'created_at');

            $sortDirection = strtolower(
                $sortInput['direction']
                ?? $request->input('sortOrder', 'desc')
            );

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

            $pageSize = (int) $request->input('pageSize', 10);
            $pageSize = max(1, min($pageSize, 100));

            $clients = $query->paginate($pageSize);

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

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
                'data' => null,
            ], 422);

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
            $user = $request->user();

            $perPage = $request->input('per_page', 10);
            $page = (int) $request->input('page', 1);
            $search = $request->input('search');
            $mode = $request->input('mode');
            $organizationId = $request->input('organization_id');

            $request->validate([
                'per_page' => ['sometimes', function ($attribute, $value, $fail) {
                    if (
                        $value !== 'all'
                        && (!is_numeric($value) || (int) $value < 1 || (int) $value > 100)
                    ) {
                        $fail('The per_page field must be all or an integer between 1 and 100.');
                    }
                }],
                'page' => 'sometimes|integer|min:1',
                'search' => 'sometimes|nullable|string|max:255',
                'mode' => 'sometimes|nullable|in:1,3',
                'organization_id' => 'sometimes|nullable|integer|exists:organizations,id',
            ]);

            $organizationIds = $user->organizations()
                ->wherePivot('status', 'active')
                ->pluck('organizations.id');

            if (!empty($organizationId)) {
                if (!$organizationIds->contains((int) $organizationId)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You are not authorized to access this organization.',
                        'data' => null,
                    ], 403);
                }
            }

            $query = Client::with([
                'contacts',
                'projects',
                'organization',
            ])->whereIn('organization_id', $organizationIds);

            if (!empty($organizationId)) {
                $query->where('organization_id', $organizationId);
            }

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('phone', 'like', '%' . $search . '%');
                });
            }

            if ($perPage === 'all') {
                $clients = $query->get();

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

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
                'data' => null,
            ], 422);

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

    // Create client

    public function store(
        Request $request,
        OrganizationService $organizationService
    ) {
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

            $user = $request->user();

            $isMember = $organizationService->belongsToActiveOrganization(
                $user,
                (int) $data['organization_id']
            );

            if (!$isMember) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to create clients in this organization.',
                    'data' => null,
                ], 403);
            }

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

    // Get a single client

    public function show(int $id, Request $request)
    {
        try {
            $user = $request->user();

            $client = Client::with([
                'organization',
                'contacts',
                'projects',
            ])
                ->whereHas('organization.users', function ($query) use ($user) {
                    $query->where('users.id', $user->id)
                        ->where('organization_users.status', 'active');
                })
                ->find($id);

            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client not found or you are not authorized to access it.',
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

    // Update client

    public function update(
        Request $request,
        int $id,
        OrganizationService $organizationService
    ) {
        try {
            $user = $request->user();

            $client = Client::whereHas('organization.users', function ($query) use ($user) {
                $query->where('users.id', $user->id)
                    ->where('organization_users.status', 'active');
            })->find($id);

            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client not found or you are not authorized to update it.',
                    'data' => null,
                ], 404);
            }

            $data = $request->validate([
                'organization_id' => 'sometimes|required|integer|exists:organizations,id',
                'name' => [
                    'sometimes',
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('clients', 'name')
                        ->where(function ($query) use ($request, $id) {
                            $organizationId = $request->input('organization_id');

                            if ($organizationId === null) {
                                $organizationId = Client::whereKey($id)
                                    ->value('organization_id');
                            }

                            return $query->where('organization_id', $organizationId);
                        })
                        ->ignore($id),
                ],
                'email' => 'sometimes|nullable|email|max:255',
                'phone' => 'sometimes|nullable|string|max:20',
                'address' => 'sometimes|nullable|string',
                'website' => 'sometimes|nullable|string|max:255',
                'status' => 'sometimes|boolean',
            ]);

            if (isset($data['organization_id'])) {
                $isMember = $organizationService->belongsToActiveOrganization(
                    $user,
                    (int) $data['organization_id']
                );

                if (!$isMember) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You are not authorized to move this client to the selected organization.',
                        'data' => null,
                    ], 403);
                }
            }

            $client->update($data);

            $client->load([
                'organization',
                'contacts',
                'projects',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Client updated successfully.',
                'data' => new ClientResource($client),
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

    // Delete client

    public function destroy(int $id, Request $request)
    {
        try {
            $user = $request->user();

            $client = Client::whereHas('organization.users', function ($query) use ($user) {
                $query->where('users.id', $user->id)
                    ->where('organization_users.status', 'active');
            })->find($id);

            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client not found or you are not authorized to delete it.',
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

    public function viewDetail(Request $request, int $id)
    {
        try {
            $user = $request->user();

            $client = Client::with([
                'organization',
                'contacts',
                'projects',
            ])
                ->whereHas('organization.users', function ($query) use ($user) {
                    $query->where('users.id', $user->id)
                        ->where('organization_users.status', 'active');
                })
                ->find($id);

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

            $totalBudget = (float) $projects->sum('budget');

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

                        'organization' => $client->organization ? [
                            'id' => $client->organization->id,
                            'name' => $client->organization->name,
                            'slug' => $client->organization->slug,
                        ] : null,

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

                        'statistics' => [
                            'total_projects' => $totalProjects,
                            'pending_projects' => $pendingProjects,
                            'ongoing_projects' => $ongoingProjects,
                            'completed_projects' => $completedProjects,
                            'cancelled_projects' => $cancelledProjects,
                            'total_budget' => round($totalBudget, 2),
                        ],
                    ],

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
                'data' => null,
            ], 500);
        }
    }

    // Fetch client with its organization and organization users

    public function getClientUsersAndOrganizations(Request $request)
    {
        try {
            $user = $request->user();

            $request->validate([
                'client_id' => 'sometimes|nullable|integer|min:1',
                'search' => 'sometimes|nullable|string|max:255',
            ]);

            $clientId = $request->input(
                'client_id',
                $request->route('id')
            );

            if (
                !$clientId
                || !filter_var($clientId, FILTER_VALIDATE_INT)
                || $clientId <= 0
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'A valid Client ID is required.',
                    'organization_users' => [],
                    'organizations' => [],
                ], 422);
            }

            $client = Client::with([
                'organization.users' => function ($query) {
                    $query->wherePivot('status', 'active');
                },
            ])
                ->whereHas('organization.users', function ($query) use ($user) {
                    $query->where('users.id', $user->id)
                        ->where('organization_users.status', 'active');
                })
                ->find($clientId);

            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client not found or you are not authorized to access it.',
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
                'client_id' => $request->input('client_id')
                    ?? $request->route('id'),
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

    public function getClientEfficiency(Request $request, int $id)
    {
        try {
            $user = $request->user();

            $client = Client::whereHas('organization.users', function ($query) use ($user) {
                $query->where('users.id', $user->id)
                    ->where('organization_users.status', 'active');
            })->find($id);

            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client not found or you are not authorized to access it.',
                    'data' => null,
                ], 404);
            }

            $projects = ClientProject::where('client_id', $client->id);

            $totalProjects = (clone $projects)->count();

            $completedProjects = (clone $projects)
                ->where('status', 'completed')
                ->count();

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