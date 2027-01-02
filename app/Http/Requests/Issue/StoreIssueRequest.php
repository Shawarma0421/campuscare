<?php

namespace App\Http\Requests\Issue;

use App\Models\Issue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission is checked by IssuePolicy in the controller
    }

    public function rules(): array
    {
        return [
            'title'             => ['required', 'string', 'max:255'],
            'description'       => ['required', 'string', 'max:5000'],
            'category_id'       => ['required', 'exists:categories,id'],
            'priority'          => ['nullable', Rule::in(Issue::PRIORITIES)],
            'location_building' => ['required', 'string', 'max:100'],
            'location_floor'    => ['nullable', 'string', 'max:20'],
            'location_room'     => ['nullable', 'string', 'max:100'],
            'photos'            => ['nullable', 'array', 'max:3'],
            'photos.*'          => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], // 5 MB each
        ];
    }
}