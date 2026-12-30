<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route is already limited to admins with the role:admin middleware
    }

    public function rules(): array
    {
        return [
            'role'          => ['sometimes', Rule::in(['student', 'staff', 'admin'])],
            'status'        => ['sometimes', Rule::in(['active', 'pending', 'disabled'])],
            'department_id' => ['sometimes', 'nullable', 'exists:departments,id'],
        ];
    }
}