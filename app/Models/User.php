<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Contracts\HasUuid;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasUuid;

    /**
     * The attributes that are mass assignable.
     *
     * Note: include uuid (optional), provider_id, role so tests/policies work.
     * We can instead do: protected $guarded = [];
     *
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'provider_id',
        'role',
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Role helpers
    public function isProvider(): bool { 
        return $this->role === 'provider' || $this->role === 'admin'; 
    }
    
    public function isStaff(): bool { 
        return $this->role === 'staff'; 
    }
    
    public function isPatient(): bool { 
        return $this->role === 'patient'; 
    }
    
    public function isAdmin(): bool { 
        return $this->role === 'admin'; 
    }

    // Relations
    public function patient() { 
        return $this->hasOne(Patient::class); 
    }
    
    public function ownedProviders() { 
        return $this->hasMany(Provider::class, 'owner_user_id'); 
    }
    
    public function staffAssignments(){ 
        return $this->hasMany(StaffAssignment::class); 
    }
}
