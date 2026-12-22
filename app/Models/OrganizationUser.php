<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationUser extends Model
{
    protected $table = 'organization_users';

    protected $fillable = [
        'organization_id',
        'user_id',
        'status',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
        ];
    }

    // Membership belongs to one organization
    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    // Membership belongs to one user
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}