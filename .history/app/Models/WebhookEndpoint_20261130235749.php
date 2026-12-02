<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebhookEndpoint extends Model
{
    use HasFactory;
    protected $fillable = ['tenant_id', 'url', 'secret', 'subscribed_events', 'is_active'];
    protected $casts = ['subscribed_events' => 'array', 'is_active' => 'boolean'];
    protected $hidden = ['secret']; // API তে secret যেন না দেখায়

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function deliveries() { return $this->hasMany(WebhookDelivery::class); }
}