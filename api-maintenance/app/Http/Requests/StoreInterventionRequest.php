<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInterventionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10'],
            'priority' => ['required', 'string', Rule::in(['low', 'medium', 'high'])],
            'status' => ['required', 'string', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'estimated_cost' => ['required', 'integer', 'min:0'],
            'reported_at' => ['required', 'date'],
            'resolved_at' => ['nullable', 'date', 'after_or_equal:reported_at'],
            'is_urgent' => ['sometimes', 'boolean'],
            'equipment_id' => ['required', 'integer', 'exists:equipment,id'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
        ];
    }
}
