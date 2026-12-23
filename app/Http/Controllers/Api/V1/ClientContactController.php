<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientContactRequest;
use App\Http\Requests\UpdateClientContactRequest;
use App\Http\Resources\ClientContactResource;
use App\Services\ClientContactService;
use Illuminate\Http\Request;

class ClientContactController extends Controller
{
    protected $clientContactService;

    public function __construct(ClientContactService $clientContactService)
    {
        $this->clientContactService = $clientContactService;
    }

// Fetch all contacts with filters and pagination
public function index(Request $request)
{
    // Get filter values from request
    $filters = $request->only([
        'client_id',
        'search',
        'is_primary',
        'sort',
        'page',
        'pageSize'
    ]);

    // Fetch paginated contacts
    $contacts = $this->clientContactService->getAllContacts($filters);

    return response()->json([
        'success' => true,
        'message' => 'Client contacts fetched successfully.',

        'data' => ClientContactResource::collection($contacts)->resolve($request),

        // Pagination information
        'pagination' => [
            'current_page' => $contacts->currentPage(),
            'last_page' => $contacts->lastPage(),
            'per_page' => $contacts->perPage(),
            'total' => $contacts->total(),
            'from' => $contacts->firstItem(),
            'to' => $contacts->lastItem(),
        ],

        // Applied filters
        'filters' => $filters,
    ]);
}

    // Create a contact
    public function store(StoreClientContactRequest $request)
    {
        $contact = $this->clientContactService->createContact(
            $request->validated()
        );

        return response()->json([
            'message' => 'Contact created successfully',
            'data' => new ClientContactResource($contact)
        ], 201);
    }

    // Fetch a single contact
    public function show(int $id)
    {
        $contact = $this->clientContactService->getContactById($id);

        return new ClientContactResource($contact);
    }

    // Update a contact
    public function update(UpdateClientContactRequest $request, int $id)
    {
        $contact = $this->clientContactService->updateContact(
            $id,
            $request->validated()
        );

        return response()->json([
            'message' => 'Contact updated successfully',
            'data' => new ClientContactResource($contact)
        ]);
    }

    // Delete a contact
    public function destroy(int $id)
    {
        $this->clientContactService->deleteContact($id);

        return response()->json([
            'message' => 'Contact deleted successfully'
        ]);
    }
}