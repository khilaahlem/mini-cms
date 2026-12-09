<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexInterventionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'equipment' => ['nullable', 'string', 'exists:equipment,slug'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
