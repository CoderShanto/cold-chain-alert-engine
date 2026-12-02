<?php

namespace App\Http\Middleware;

use App\Models\SensorApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SensorApiKeyAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1. হেডার থেকে API Key নেওয়া
        $apiKey = $request->header('X-Sensor-Key');

        if (! $apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'Sensor API key is missing.',
            ], 401);
        }

        // 2. Key টি Hash করা (Database-এ Hashed অবস্থায় সেভ থাকে)
        $keyHash = hash('sha256', $apiKey);

        // 3. Hash করা Key ডাটাবেসে আছে কিনা চেক করা
        $sensorKeyRecord = SensorApiKey::where('key_hash', $keyHash)->first();

        if (! $sensorKeyRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid sensor API key.',
            ], 401);
        }

        // 4. পরবর্তীতে ব্যবহারের জন্য রিকোয়েস্টে Tenant সেট করা
        $request->attributes->set('tenant_id', $sensorKeyRecord->tenant_id);

        return $next($request);
    }
}
