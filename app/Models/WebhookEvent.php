<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'event_id', 'event_type', 'payload'];

    protected $casts = ['payload' => 'array'];

    public function deliveries()
    {
        return $this->hasMany(WebhookDelivery::class);
    }
}
