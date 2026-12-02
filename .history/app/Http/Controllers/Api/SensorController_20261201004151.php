<?php

namespace App\Http\Controllers\Api;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSensorRequest;
use App\Http\Requests\UpdateSensorRequest;
use App\Http\Resources\SensorResource;
use App\Models\Sensor;
use Illuminate\Http\Request;

class SensorController extends Controller
{
    // GET /api/sensors
    public function index(Request $request)
    {
        $tenant = $request->attributes->get('tenant');

        // শুধুমাত্র ওই টেন্যান্টের সেন্সরগুলো লোড করা (Data Isolation)
        $sensors = Sensor::where('tenant_id', $tenant->id)->paginate(15);

        return SensorResource::collection($sensors);
    }

    // POST /api/sensors
    public function store(StoreSensorRequest $request)
    {
        // Policy চেক করা (Disqualification এড়াতে)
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
        // টেন্যান্ট চেক করা (Cross-tenant access prevention -> 404)
        if ($sensor->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        return new SensorResource($sensor);
    }

    // PUT /api/sensors/{sensor}
    public function update(UpdateSensorRequest $request, Sensor $sensor)
    {
        $this->authorize('update', $sensor);

        if ($sensor->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        $sensor->update($request->validated());

        return new SensorResource($sensor);
    }

    // DELETE /api/sensors/{sensor}
    public function destroy(Request $request, Sensor $sensor)
    {
        $this->authorize('delete', $sensor);

        if ($sensor->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        $sensor->delete();

        return response()->json(['message' => 'Sensor deleted successfully.'], 200);
    }
}
