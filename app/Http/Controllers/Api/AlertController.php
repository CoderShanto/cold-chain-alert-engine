<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $tenant = $request->attributes->get('tenant');

        $alerts = Alert::with(['sensor:id,sensor_id,name', 'rule:id,condition,threshold'])
            ->where('tenant_id', $tenant->id)
            ->when($request->sensor_id, fn ($q) => $q->where('sensor_id', $request->sensor_id))
            ->when($request->state, fn ($q) => $q->where('state', $request->state))
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => $alerts->map(fn ($alert) => [
                'id' => $alert->id,
                'sensor_id' => $alert->sensor->sensor_id,
                'sensor_name' => $alert->sensor->name,
                'rule' => $alert->rule ? "{$alert->rule->condition} {$alert->rule->threshold}" : null,
                'state' => $alert->state,
                'trigger_value' => $alert->trigger_value,
                'started_at' => $alert->started_at,
                'ended_at' => $alert->ended_at,
            ]),
            'meta' => [
                'current_page' => $alerts->currentPage(),
                'last_page' => $alerts->lastPage(),
                'total' => $alerts->total(),
            ],
        ]);
    }
}
