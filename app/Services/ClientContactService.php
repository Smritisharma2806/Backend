<?php

namespace App\Services;

use App\Models\ClientContact;
use Illuminate\Support\Facades\DB;

class ClientContactService
{

  // Fetch contacts with filters and pagination
public function getAllContacts(array $filters = [])
{
    $query = ClientContact::with('client');

    // Filter by client ID
    if (!empty($filters['client_id'])) {
        $query->where('client_id', $filters['client_id']);
    }

    // Search by name, email or phone
    if (!empty($filters['search'])) {
        $query->where(function ($q) use ($filters) {
            $q->where('name', 'like', '%' . $filters['search'] . '%')
              ->orWhere('email', 'like', '%' . $filters['search'] . '%')
              ->orWhere('phone', 'like', '%' . $filters['search'] . '%');
        });
    }

    // Filter by primary contact
    if (isset($filters['is_primary'])) {
        $query->where('is_primary', $filters['is_primary']);
    }

    // Sorting
    $sort = $filters['sort'] ?? 'latest';

    if ($sort === 'oldest') {
        $query->oldest();
    } else {
        $query->latest();
    }

    // Pagination
    $pageSize = (int) ($filters['pageSize'] ?? 10);

    return $query->paginate($pageSize);
}

    // Create a new contact
    
public function createContact(array $data)
{
    return DB::transaction(function () use ($data) {

        // If this contact is primary, remove primary status from other contacts
        if (!empty($data['is_primary'])) {
            ClientContact::where('client_id', $data['client_id'])
                ->update(['is_primary' => false]);
        }

        // Create the contact
        $contact = ClientContact::create($data);

        return $contact->load('client');
    });
}

    // Fetch a single contact by ID
    public function getContactById(int $id)
    {
        return ClientContact::with('client')->findOrFail($id);
    }


    
// Update an existing contact
public function updateContact(int $id, array $data)
{
    return DB::transaction(function () use ($id, $data) {

        // Find the contact
        $contact = ClientContact::findOrFail($id);

        // Determine which client this contact will belong to
        $clientId = $data['client_id'] ?? $contact->client_id;

        // If this contact is being marked as primary
        if (!empty($data['is_primary'])) {

            // Remove primary status from other contacts of the same client
            ClientContact::where('client_id', $clientId)
                ->where('id', '!=', $id)
                ->update(['is_primary' => false]);
        }

        // Update contact details
        $contact->update($data);

        return $contact->load('client');
    });
}

    // Delete a contact
    public function deleteContact(int $id)
    {
        $contact = ClientContact::findOrFail($id);

        return $contact->delete();
    }
}