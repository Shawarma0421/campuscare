<?php

namespace App\Http\Requests\Issue;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Can only assign to an active staff member
            'assigned_to'   => ['nullable', Rule::exists('users', 'id')->where('role', 'staff')->where('status', 'active')],
            'department_id' => ['nullable', 'exists:departments,id'],
        ];
    }
}