<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'sensor_id', 'alert_rule_id', 'state', 'started_at', 'ended_at', 'trigger_value'];

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime', 'trigger_value' => 'float'];

    public function sensor()
    {
        return $this->belongsTo(Sensor::class);
    }

    public function rule()
    {
        return $this->belongsTo(AlertRule::class, 'alert_rule_id');
    }
}
