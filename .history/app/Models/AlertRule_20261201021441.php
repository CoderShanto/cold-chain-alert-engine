<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlertRule extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'sensor_id', 'condition', 'threshold', 'duration_minutes', 'is_active'];

    protected $casts = ['threshold' => 'float', 'duration_minutes' => 'integer', 'is_active' => 'boolean'];

    
    // ডিফল্ট মান সেট করা
    protected $attributes = [
        'is_active' => true,
    ];

    public function sensor()
    {
        return $this->belongsTo(Sensor::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }
}
