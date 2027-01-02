<?php

namespace App\Http\Requests;

use App\Models\Issue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // admin-only routes (role:admin middleware)
    }

    public function rules(): array
    {
        // Creating (POST) needs a name; updating can send only the changed fields
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name'             => [$required, 'string', 'max:100', Rule::unique('categories', 'name')->ignore($this->route('category'))],
            'description'      => ['nullable', 'string', 'max:1000'],
            'icon'             => ['nullable', 'string', 'max:100'],
            'color_code'       => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'default_priority' => ['sometimes', Rule::in(Issue::PRIORITIES)],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }
}