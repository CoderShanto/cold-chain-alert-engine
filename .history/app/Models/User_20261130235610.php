<?php
namespace App\Models;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['email_verified_at' => 'datetime', 'password' => 'hashed'];

    public function tenants() { return $this->belongsToMany(Tenant::class, 'tenant_user')->withPivot('role')->withTimestamps(); }

    // Helper to check role for a specific tenant
    public function getRoleForTenant(Tenant $tenant): ?string {
        $pivot = $this->tenants()->where('tenant_id', $tenant->id)->first();
        return $pivot ? $pivot->pivot->role : null;
    }
}