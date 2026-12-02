<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAlertRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'condition' => 'sometimes|required|in:>,<',
            'threshold' => 'sometimes|required|numeric',
            'duration_minutes' => 'sometimes|required|integer|min:0',
        ];
    }
}
