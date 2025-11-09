<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserRole extends Model
{
    // Table already matches Laravel's pluralization
    protected $table = 'user_roles';

    // Pivot-style fillable
    protected $fillable = [
        'user_id',
        'role',   // enum in DB: patient|provider|staff|admin
    ];

    // Cast as string (DB enum maps to string in PHP)
    protected $casts = [
        'role' => 'string',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Convenience scopes
    public function scopeForUser($q, int $userId)
    {
        return $q->where('user_id', $userId);
    }

    public function scopeRole($q, string $role)
    {
        return $q->where('role', $role);
    }
}
