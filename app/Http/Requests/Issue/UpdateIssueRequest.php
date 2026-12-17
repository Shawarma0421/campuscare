<?php

namespace App\Http\Requests\Issue;

use App\Models\Issue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // "sometimes" = only check a field if it was sent, so partial edits work
        return [
            'title'             => ['sometimes', 'required', 'string', 'max:255'],
            'description'       => ['sometimes', 'required', 'string', 'max:5000'],
            'category_id'       => ['sometimes', 'required', 'exists:categories,id'],
            'priority'          => ['sometimes', 'required', Rule::in(Issue::PRIORITIES)],
            'location_building' => ['sometimes', 'required', 'string', 'max:100'],
            'location_floor'    => ['sometimes', 'nullable', 'string', 'max:20'],
            'location_room'     => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}