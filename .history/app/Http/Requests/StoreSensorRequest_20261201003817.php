<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSensorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sensor_id' => 'required|string|unique:sensors,sensor_id,NULL,id,tenant_id,' . request()->attributes->get('tenant')?->id,
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'unit' => 'nullable|string|max:10',
            'offline_after_minutes' => 'nullable|integer|min:1',
        ];
    }
}