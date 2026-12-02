<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSensorRequest;
use App\Http\Requests\UpdateSensorRequest;
use App\Http\Resources\SensorResource;
use App\Models\Sensor;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests; // <-- এই লাইনটি যোগ করুন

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
}