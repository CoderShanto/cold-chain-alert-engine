<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAlertRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sensor_id' => 'required|string|exists:sensors,sensor_id',
            'condition' => 'required|in:>,<',
            'threshold' => 'required|numeric',
            'duration_minutes' => 'required|integer|min:0',
        ];
    }
}
