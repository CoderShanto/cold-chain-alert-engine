<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sensor_id' => 'required|string|exists:sensors,sensor_id',
            'value' => 'required|numeric',
            'timestamp' => 'required|date|before:5 minutes', // ভবিষ্যতের ৫ মিনিটের বেশি সময় রিজেক্ট
        ];
    }
}
