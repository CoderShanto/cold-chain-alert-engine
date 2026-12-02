<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSensorRequest;
use App\Http\Requests\UpdateSensorRequest;
use App\Http\Resources\SensorResource;
use App\Models\Sensor;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request; // <-- এই লাইনটি যোগ করুন

class SensorController extends Controller
{
    use AuthorizesRequests; // <-- এই লাইনটি যোগ করুন

    // GET /api/sensors
    public function index(Request $request)
    {
        $tenant = $request->attributes->get('tenant');

        $sensors = Sensor::where('tenant_id', $tenant->id)->paginate(15);

        return SensorResource::collection($sensors);
    }

    // POST /api/sensors
    public function store(StoreSensorRequest $request)
    {
        $this->authorize('create', Sensor::class);

        $tenant = $request->attributes->get('tenant');

        $sensor = Sensor::create([
            'tenant_id' => $tenant->id,
            'sensor_id' => $request->sensor_id,
            'name' => $request->name,
            'location' => $request->location,
            'unit' => $request->unit ?? '°C',
            'offline_after_minutes' => $request->offline_after_minutes ?? 15,
        ]);

        return new SensorResource($sensor);
    }

    // GET /api/sensors/{sensor}
    public function show(Request $request, Sensor $sensor)
    {
        if ($sensor->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        return new SensorResource($sensor);
    }

    // PUT /api/sensors/{sensor}
    public function update(UpdateSensorRequest $request, Sensor $sensor)
    {
        $this->authorize('update', $sensor); // এখন আর এরর আসবে না

        if ($sensor->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        $sensor->update($request->validated());

        return new SensorResource($sensor);
    }

    // DELETE /api/sensors/{sensor}
    public function destroy(Request $request, Sensor $sensor)
    {
        $this->authorize('delete', $sensor); // এখন আর এরর আসবে না

        if ($sensor->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        $sensor->delete();

        return response()->json(['message' => 'Sensor deleted successfully.'], 200);
    }

    public function status(Request $request)
    {
        $tenant = $request->attributes->get('tenant');

        $sensors = \App\Models\Sensor::where('tenant_id', $tenant->id)->get();

        $statusData = $sensors->map(function ($sensor) {
            // সর্বশেষ রিডিং
            $latestReading = $sensor->readings()->latest('timestamp')->first();
            
            // বর্তমান অ্যালার্ট স্টেট
            $activeAlert = \App\Models\Alert::where('sensor_id', $sensor->id)
                ->where('state', 'ALERTING')
                ->first();

            return [
                'sensor_id' => $sensor->sensor_id,
                'name' => $sensor->name,
                'location' => $sensor->location,
                'is_active' => $sensor->is_active,
                'latest_reading' => $latestReading ? [
                    'value' => $latestReading->value,
                    'timestamp' => $latestReading->timestamp->toIso8601String(),
                ] : null,
                'current_state' => $activeAlert ? 'ALERTING' : 'OK',
                'trigger_value' => $activeAlert?->trigger_value,
            ];
        });

        return response()->json(['data' => $statusData]);
    }
}


    