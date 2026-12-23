<?php

namespace App\Services;

use App\Models\ClientProject;

class ClientProjectService
{
    // Fetch all projects with their related clients
   public function getAllProjects(array $filters = [])
{
    $query = ClientProject::with('client');

    // Filter projects by client ID
    if (!empty($filters['client_id'])) {
        $query->where('client_id', $filters['client_id']);
    }

    // Search by project name or description
    if (!empty($filters['search'])) {
        $query->where(function ($q) use ($filters) {
            $q->where('name', 'like', '%' . $filters['search'] . '%')
              ->orWhere('description', 'like', '%' . $filters['search'] . '%');
        });
    }

    // Filter by project status
    if (!empty($filters['status'])) {
        $query->where('status', $filters['status']);
    }

    // Sorting
    $sort = $filters['sort'] ?? 'latest';

    if ($sort === 'oldest') {
        $query->oldest();
    } else {
        $query->latest();
    }

    // Return 10 projects per page
    return $query->paginate(10);
}

    // Create a new project
    public function createProject(array $data)
    {
        return ClientProject::create($data);
    }

    // Fetch a single project by ID
    public function getProjectById(int $id)
    {
        return ClientProject::with('client')->findOrFail($id);
    }

    // Update an existing project
    public function updateProject(int $id, array $data)
    {
        $project = ClientProject::findOrFail($id);

        $project->update($data);

        return $project->load('client');
    }

    // Delete a project
    public function deleteProject(int $id)
    {
        $project = ClientProject::findOrFail($id);

        return $project->delete();
    }
}