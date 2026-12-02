<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReadingRequest;
use App\Jobs\ProcessSensorReading;
use Illuminate\Http\Request;

class ReadingController extends Controller
{
    public function store(StoreReadingRequest $request)
    {
        // মিডলওয়্যার থেকে Tenant ID নেওয়া
        $tenantId = $request->attributes->get('tenant_id');

        // Queue-তে জব পাঠানো (দ্রুত রেসপন্স দেওয়ার জন্য)
        ProcessSensorReading::dispatch(
            $tenantId,
            $request->sensor_id,
            $request->value,
            $request->timestamp
        );

        // 202 Accepted রিটার্ন করা
        return response()->json([
            'success' => true,
            'message' => 'Reading accepted for processing.'
        ], 202);
    }
}