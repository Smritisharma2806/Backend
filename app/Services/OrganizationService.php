<?php

namespace App\Services;

use App\Models\User;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;

class OrganizationService
{
    // Create an organization and add its creator as a member
    public function createForUser(User $user, array $data): Organization
    {
        return DB::transaction(function () use ($user, $data) {

            // Create organization
            $organization = Organization::create($data);

            // Add creator to organization_users pivot table
            $organization->users()->attach($user->id, [
                'status' => 'active',
                'joined_at' => now(),
            ]);

            return $organization->load('users');
        });
    }
    

    public function belongsToActiveOrganization(
    User $user,
    int $organizationId
): bool {
    return $user->organizations()
        ->where('organizations.id', $organizationId)
        ->wherePivot('status', 'active')
        ->exists();
}


    // Get all organizations belonging to a user
    public function getOrganizationsForUser(User $user)
    {
        return $user->organizations()
            ->latest()
            ->get();
    }

    // Get one organization only if the user is a member
    public function getOrganizationForUser( User $user, int $organizationId ): Organization
    {
        return $user->organizations()
            ->where('organizations.id', $organizationId)
            ->wherePivot('status', 'active')
            ->firstOrFail();
    }
    // Update an organization belonging to the user
    public function updateOrganization(User $user, int $organizationId, array $data ): Organization
    {
        $organization = $this->getOrganizationForUser(
            $user,
            $organizationId
        );

        $organization->update($data);

        return $organization;
    }

    // Delete an organization belonging to the user
    public function deleteOrganization( User $user, int $organizationId ): void 
    {
        $organization = $this->getOrganizationForUser(
            $user,
            $organizationId
        );

        $organization->delete();
    }
}
