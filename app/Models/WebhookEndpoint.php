<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebhookEndpoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'url', 'secret', 'subscribed_events', 'is_active',
    ];

    protected $casts = [
        'subscribed_events' => 'array',
        'is_active' => 'boolean',
        // Secret কে এনক্রিপ্ট করে রাখা হবে, যাতে ডাটাবেসে সেফ থাকে এবং লগে না আসে
        'secret' => 'encrypted',
    ];

    // API রেসপন্সে secret যাতে না আসে তার জন্য
    protected $hidden = ['secret'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function deliveries()
    {
        return $this->hasMany(WebhookDelivery::class);
    }
}
