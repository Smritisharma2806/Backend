<?php

namespace App\Services;

use App\Models\User;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;

class OrganizationService
{
    public function createForUser(User $user, array $data): Organization
    {
        return DB::transaction(function () use ($user, $data) {

            // Create organization
            $organization = Organization::create($data);

            // Add creator as an organization member
            $organization->users()->attach($user->id, [
                'status' => 'active',
                'joined_at' => now(),
            ]);

            return $organization;
        });
    }
}