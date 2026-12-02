<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => 'required|url|max:2048',
            'secret' => 'required|string|min:16', // শক্তিশালী সিক্রেট
            'subscribed_events' => 'required|array|min:1',
            'subscribed_events.*' => 'in:alert.triggered,alert.resolved,sensor.offline',
            'is_active' => 'sometimes|boolean',
        ];
    }
}
