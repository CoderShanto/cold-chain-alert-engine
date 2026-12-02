<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reading extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'sensor_id', 'value', 'timestamp'];

    protected $casts = ['value' => 'float', 'timestamp' => 'datetime'];

    public function sensor()
    {
        return $this->belongsTo(Sensor::class);
    }
}
