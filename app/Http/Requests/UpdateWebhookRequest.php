<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => 'sometimes|required|url|max:2048',
            'secret' => 'sometimes|required|string|min:16',
            'subscribed_events' => 'sometimes|required|array|min:1',
            'subscribed_events.*' => 'in:alert.triggered,alert.resolved,sensor.offline',
            'is_active' => 'sometimes|boolean',
        ];
    }
}
