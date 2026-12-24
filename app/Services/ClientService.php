<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientProject;
use App\Models\ClientContact;


class ClientService
{
    // Fetch clients with filters, sorting and pagination
    public function getAllClients(array $filters = [])
    {
        $query = Client::with('organization');

        // Filter by organization
        if (!empty($filters['organization_id'])) {
            $query->where('organization_id', $filters['organization_id']);
        }

        // Search by client name or email
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('email', 'like', '%' . $filters['search'] . '%');
            });
        }

        // Filter by status (0 = inactive, 1 = active)
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Sort by latest or oldest
        $sort = $filters['sort'] ?? 'latest';

        if ($sort === 'oldest') {
            $query->oldest();
        } else {
            $query->latest();
        }

        // Pagination settings
        $pageSize = (int) ($filters['pageSize'] ?? 10);

        return $query->paginate($pageSize);
    }

    // Create a new client
    public function createClient(array $data)
    {
        $client = Client::create($data);

        return $client->load('organization');
    }

    // Fetch a single client
    public function getClientById(int $id)
    {
        return Client::with('organization')->findOrFail($id);
    }

    // Update an existing client
    public function updateClient(int $id, array $data)
    {
        $client = Client::findOrFail($id);

        $client->update($data);

        return $client->load('organization');
    }

    // Delete a client
    public function deleteClient(int $id)
    {
        $client = Client::findOrFail($id);

        return $client->delete();
    }
     
    
    // Find clients using a contact email
    public function getClientIdsByContactEmail(string $email)
    {
    return ClientContact::where('email', $email)
        ->distinct()
        ->pluck('client_id')
        ->values();
    }


    // Fetch complete details of a client
   public function getClientDetails(int $id)
   {
    return Client::with([
        'organization',
        'projects',
    ])->findOrFail($id);
    }
    
    // Fetch client with its organization and organization users
    public function getClientWithUsersAndOrganization(int $id)
    {
     return Client::with([
        'organization.users',
    ])->findOrFail($id);
    }
    

    // Calculate client project completion efficiency
   public function calculateEfficiency(int $clientId): array
   {
    $projects = ClientProject::where('client_id', $clientId);

    $totalProjects = $projects->count();

    $completedProjects = (clone $projects)
        ->where('status', 'completed')
        ->count();

    $efficiency = $totalProjects > 0
        ? round(($completedProjects / $totalProjects) * 100, 2)
        : 0;

    return [
        'total_projects' => $totalProjects,
        'completed_projects' => $completedProjects,
        'efficiency_percentage' => $efficiency,
    ];
    }
}
