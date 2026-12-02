<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSensorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $sensor = $this->route('sensor');

        return [
            'name' => 'sometimes|required|string|max:255',
            'location' => 'nullable|string|max:255',
            'unit' => 'nullable|string|max:10',
            'offline_after_minutes' => 'nullable|integer|min:1',
        ];
    }
}
