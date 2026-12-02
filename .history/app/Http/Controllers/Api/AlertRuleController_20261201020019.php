<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAlertRuleRequest;
use App\Http\Requests\UpdateAlertRuleRequest;
use App\Http\Resources\AlertRuleResource;
use App\Models\AlertRule;
use App\Models\Sensor;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class AlertRuleController extends Controller
{
    use AuthorizesRequests;

    // GET /api/alert-rules
    public function index(Request $request)
    {
        $tenant = $request->attributes->get('tenant');
        
        $rules = AlertRule::where('tenant_id', $tenant->id)
            ->with('sensor')
            ->paginate(15);

        return AlertRuleResource::collection($rules);
    }

    // POST /api/alert-rules
    public function store(StoreAlertRuleRequest $request)
    {
        $this->authorize('create', AlertRule::class);

        $tenant = $request->attributes->get('tenant');

        // সেন্সরটি ওই টেন্যান্টের কিনা চেক করা
        $sensor = Sensor::where('tenant_id', $tenant->id)
            ->where('sensor_id', $request->sensor_id)
            ->firstOrFail();

        $rule = AlertRule::create([
            'tenant_id' => $tenant->id,
            'sensor_id' => $sensor->id,
            'condition' => $request->condition,
            'threshold' => $request->threshold,
            'duration_minutes' => $request->duration_minutes,
        ]);

        return new AlertRuleResource($rule);
    }

    // GET /api/alert-rules/{alert_rule}
    public function show(Request $request, AlertRule $alertRule)
    {
        if ($alertRule->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        return new AlertRuleResource($alertRule->load('sensor'));
    }

    // PUT /api/alert-rules/{alert_rule}
    public function update(UpdateAlertRuleRequest $request, AlertRule $alertRule)
    {
        $this->authorize('update', $alertRule);

        if ($alertRule->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        $alertRule->update($request->validated());

        return new AlertRuleResource($alertRule);
    }

    // DELETE /api/alert-rules/{alert_rule}
    public function destroy(Request $request, AlertRule $alertRule)
    {
        $this->authorize('delete', $alertRule);

        if ($alertRule->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        $alertRule->delete();

        return response()->json(['message' => 'Alert rule deleted successfully.'], 200);
    }
}