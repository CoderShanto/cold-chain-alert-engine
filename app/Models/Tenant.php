<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    public function users()
    {
        return $this->belongsToMany(User::class, 'tenant_user')->withPivot('role')->withTimestamps();
    }

    public function sensors()
    {
        return $this->hasMany(Sensor::class);
    }

    public function sensorApiKeys()
    {
        return $this->hasMany(SensorApiKey::class);
    }

    public function alertRules()
    {
        return $this->hasMany(AlertRule::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }

    public function webhookEndpoints()
    {
        return $this->hasMany(WebhookEndpoint::class);
    }
}
