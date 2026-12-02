<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWebhookRequest;
use App\Http\Requests\UpdateWebhookRequest;
use App\Http\Resources\WebhookEndpointResource;
use App\Models\WebhookEndpoint;
use App\Services\SsrfGuard;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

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
        try {
            SsrfGuard::assertSafeUrl($request->url);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'URL rejected: '.$e->getMessage(),
            ], 422);
        }

        $tenant = $request->attributes->get('tenant');

        $endpoint = WebhookEndpoint::create([
            'tenant_id' => $tenant->id,
            'url' => $request->url,
            'secret' => $request->secret,
            'subscribed_events' => $request->subscribed_events,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return new WebhookEndpointResource($endpoint);
    }

    public function show(Request $request, WebhookEndpoint $webhook)
    {
        // Cross-tenant protection: অন্য টেন্যান্টের হলে 404
        if ($webhook->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        return new WebhookEndpointResource($webhook);
    }

    public function update(UpdateWebhookRequest $request, WebhookEndpoint $webhook)
    {
        // ১. ক্রস-টেন্যান্ট সুরক্ষা (404)
        if ($webhook->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        // ২. অনুমোদন চেক (403) — শুধুমাত্র মালিক
        $this->authorize('update', $webhook);

        // ৩. SSRF চেক — শুধুমাত্র যদি URL আপডেট করা হয়
        if ($request->has('url')) {
            try {
                SsrfGuard::assertSafeUrl($request->input('url'));
            } catch (\InvalidArgumentException $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'URL rejected: '.$e->getMessage(),
                ], 422);
            }
        }

        // ৪. আপডেট সম্পাদন করুন
        $webhook->update($request->validated());

        return new WebhookEndpointResource($webhook);
    }

    public function destroy(Request $request, WebhookEndpoint $webhook)
    {
        if ($webhook->tenant_id !== $request->attributes->get('tenant')->id) {
            abort(404);
        }

        $this->authorize('delete', $webhook);

        $webhook->delete();

        return response()->json(['message' => 'Webhook endpoint deleted.'], 200);
    }
}
