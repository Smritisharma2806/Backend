<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'organization_id' => $this->organization_id,

            'client_name' => $this->name,

            'client_email' => $this->email,

            'client_phone' => $this->phone,

            'client_address' => $this->address,

            'website' => $this->website,

            'status' => $this->status,

            // Include organization details
            'organization' => [
                'id' => $this->organization?->id,
                'name' => $this->organization?->name,
                'slug' => $this->organization?->slug,
            ],

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

