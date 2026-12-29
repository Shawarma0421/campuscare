<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // admin-only routes (role:admin middleware)
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name'         => [$required, 'string', 'max:100', Rule::unique('departments', 'name')->ignore($this->route('department'))],
            'email'        => ['nullable', 'email', 'max:255'],
            'sla_hours'    => ['sometimes', 'integer', 'min:1', 'max:720'],
            'head_user_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', ['staff', 'admin'])],
        ];
    }
}