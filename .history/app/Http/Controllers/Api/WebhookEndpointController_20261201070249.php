<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWebhookRequest;
use App\Http\Requests\UpdateWebhookRequest;
use App\Http\Resources\WebhookEndpointResource;
use App\Models\WebhookEndpoint;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class WebhookEndpointController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $tenant = $request->attributes->get('tenant');
        $endpoints = WebhookEndpoint::where('tenant_id', $tenant->id)->paginate(15);
        return WebhookEndpointResource::collection($endpoints);
    }

    public function store(StoreWebhookRequest $request)
    {
        $this->authorize('create', WebhookEndpoint::class);
        $tenant = $request->attributes->get('tenant');

        $endpoint = WebhookEndpoint::create([
            'tenant_id' => $tenant->id,
            'url' => $request->url,
            'secret' => $request->secret, // Model-এর encrypted cast অটোমেটিক এনক্রিপ্ট করবে
            'subscribed_events' => $request->subscribed_events,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return new WebhookEndpointResource($endpoint);
    }

    public function show(Request $request, WebhookEndpoint $webhookEndpoint)
    {
        if ($webhookEndpoint->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404); // Cross-tenant protection
        }
        return new WebhookEndpointResource($webhookEndpoint);
    }

    public function update(UpdateWebhookRequest $request, WebhookEndpoint $webhookEndpoint)
    {
        $this->authorize('update', $webhookEndpoint);
        if ($webhookEndpoint->tenant_id !== $request->attributes->get('tenant')->id) abort(404);

        $webhookEndpoint->update($request->validated());
        return new WebhookEndpointResource($webhookEndpoint);
    }

    public function destroy(Request $request, WebhookEndpoint $webhookEndpoint)
    {
        $this->authorize('delete', $webhookEndpoint);
        if ($webhookEndpoint->tenant_id !== $request->attributes->get('tenant')->id) abort(404);

        $webhookEndpoint->delete();
        return response()->json(['message' => 'Webhook endpoint deleted.'], 200);
    }
}