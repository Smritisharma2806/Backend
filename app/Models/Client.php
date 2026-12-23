<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'name',
        'email',
        'phone',
        'address',
        'website',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
        ];
    }

    // A client belongs to one organization
    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function contacts()
    {
    return $this->hasMany(ClientContact::class);
    }

    public function projects()
{
    return $this->hasMany(ClientProject::class);
}
}
