<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInterventionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('intervention')) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string', 'min:10'],
            'priority' => ['sometimes', 'required', 'string', Rule::in(['low', 'medium', 'high'])],
            'status' => ['sometimes', 'required', 'string', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'estimated_cost' => ['sometimes', 'required', 'integer', 'min:0'],
            'reported_at' => ['sometimes', 'required', 'date'],
            'resolved_at' => ['nullable', 'date', 'after_or_equal:reported_at'],
            'is_urgent' => ['sometimes', 'boolean'],
            'equipment_id' => ['sometimes', 'required', 'integer', 'exists:equipment,id'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
        ];
    }
}
