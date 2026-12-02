<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SensorApiKey extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'key_hash'];

    protected $hidden = ['key_hash'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
