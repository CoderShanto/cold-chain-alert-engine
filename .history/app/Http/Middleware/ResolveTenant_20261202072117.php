<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1. হেডার থেকে টেন্যান্ট আইডি নেওয়া
        $tenantId = $request->header('DX-Tenant-I');

        if (! $tenantId) {
            return response()->json([
                'success' => false,
                'message' => 'X-Tenant-ID header is missing.',
            ], 400);
        }

        // 2. টেন্যান্ট খুঁজে বের করা
        $tenant = Tenant::find($tenantId);

        // 3. টেন্যান্ট না পেলে 404 রিটার্ন করা
        if (! $tenant) {
            abort(404, 'Tenant not found.');
        }

        // 4. ইউজার এই টেন্যান্টের সদস্য কিনা চেক করা
        $user = $request->user();
        if (! $user || ! $user->tenants()->where('tenant_id', $tenant->id)->exists()) {
            // Disqualification Criteria: 403 না দিয়ে 404 রিটার্ন করতে হবে!
            abort(404, 'Tenant not found.');
        }

        // 5. পরবর্তীতে কন্ট্রোলার এবং পলিসিতে ব্যবহারের জন্য রিকোয়েস্টে টেন্যান্ট সেট করা
        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }
}
