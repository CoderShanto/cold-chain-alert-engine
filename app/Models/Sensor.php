<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sensor extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'sensor_id', 'name', 'location', 'unit', 'offline_after_minutes', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'offline_after_minutes' => 'integer'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function readings()
    {
        return $this->hasMany(Reading::class);
    }

    public function alertRules()
    {
        return $this->hasMany(AlertRule::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }
}
