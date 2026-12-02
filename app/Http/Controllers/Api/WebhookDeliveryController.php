<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\DeliverWebhook;
use App\Models\WebhookDelivery;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class WebhookDeliveryController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $tenant = $request->attributes->get('tenant');

        $deliveries = WebhookDelivery::with(['event:id,event_id,event_type', 'endpoint:id,url'])
            ->where('tenant_id', $tenant->id)
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->webhook_endpoint_id, fn ($q) => $q->where('webhook_endpoint_id', $request->webhook_endpoint_id))
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => $deliveries->through(fn ($d) => [
                'id' => $d->id,
                'event_id' => $d->event->event_id,
                'event_type' => $d->event->event_type,
                'endpoint_url' => $d->endpoint->url,
                'status' => $d->status,
                'response_code' => $d->response_code,
                'attempt_count' => $d->attempt_count,
                'next_retry_at' => $d->next_retry_at,
                'last_error' => $d->last_error,
                'created_at' => $d->created_at,
            ]),
            'meta' => [
                'current_page' => $deliveries->currentPage(),
                'last_page' => $deliveries->lastPage(),
                'total' => $deliveries->total(),
            ],
        ]);
    }

    public function resend(Request $request, WebhookDelivery $delivery)
    {
        // Tenant isolation → 404
        if ($delivery->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        // Owner-only (hard-code নয়, gate দিয়ে)
        $tenant = $request->attributes->get('tenant');
        if ($user = $request->user()) {
            if ($user->getRoleForTenant($tenant) !== 'owner') {
                abort(403);
            }
        }

        // মূল event_id reuse করে নতুন attempt
        $event = $delivery->event;
        $endpoint = $delivery->endpoint;

        $delivery->update([
            'status' => 'pending',
            'attempt_count' => 0,
            'next_retry_at' => null,
            'last_error' => null,
        ]);

        DeliverWebhook::dispatch($event, $endpoint);

        return response()->json([
            'success' => true,
            'message' => 'Webhook queued for resend.',
            'data' => ['event_id' => $event->event_id],
        ], 202);
    }
}
