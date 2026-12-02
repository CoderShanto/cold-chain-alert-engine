<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebhookDelivery extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'webhook_event_id', 'webhook_endpoint_id', 'status', 'response_code', 'attempt_count', 'next_retry_at', 'last_error'];

    protected $casts = ['next_retry_at' => 'datetime', 'attempt_count' => 'integer', 'response_code' => 'integer'];

    public function event()
    {
        return $this->belongsTo(WebhookEvent::class, 'webhook_event_id');
    }

    public function endpoint()
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }
}
