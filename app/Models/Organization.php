<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Organization extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'address',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
        ];
    }

    // Many-to-many relationship with users
    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'organization_users'
        )->withPivot('id', 'status', 'joined_at')
         ->withTimestamps();
    }
    // One-to-many relationship with clients
    public function clients()
{
    return $this->hasMany(Client::class);
}

    // One-to-many relationship with employees
    /*public function employees()
    {
        return $this->hasMany(Employee::class);
    }
*/
    // One-to-many relationship with departments
    /*public function departments()
    {
        return $this->hasMany(Department::class);
    }
*/
    // One-to-many relationship with projects
   /* public function projects()
    {
        return $this->hasMany(Project::class);
    }
*/
}