<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    // GET /api/v1/users?role=&status=&search=&per_page=
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'role'     => ['nullable', Rule::in(['student', 'staff', 'admin'])],
            'status'   => ['nullable', Rule::in(['active', 'pending', 'disabled'])],
            'search'   => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $users = User::query()
            ->with('department')
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return UserResource::collection($users);
    }

    // PATCH /api/v1/users/{user}  (approve, disable, change role or department)
    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $data = $request->validated();

        // An admin must not be able to lock themselves out of the system
        if ($user->is($request->user())) {
            $losesAdmin = isset($data['role']) && $data['role'] !== 'admin';
            $losesAccess = isset($data['status']) && $data['status'] !== 'active';

            if ($losesAdmin || $losesAccess) {
                throw ValidationException::withMessages([
                    'user' => ['You cannot remove your own admin access or disable your own account.'],
                ]);
            }
        }

        $before = $user->only(['role', 'status', 'department_id']);

        // role and status are not mass-assignable on purpose, so only this admin endpoint sets them
        $user->forceFill($data)->save();

        // A disabled user is logged out of every device straight away
        if ($user->status === 'disabled') {
            $user->tokens()->delete();
        }

        $changes = collect($data)
            ->filter(fn ($value, $field) => $before[$field] != $value)
            ->map(fn ($value, $field) => "{$field}: {$before[$field]} -> {$value}")
            ->implode(', ');

        if ($changes !== '') {
            AuditLog::create([
                'user_id'    => $request->user()->id,
                'action'     => 'user.updated',
                'details'    => "User #{$user->id} ({$user->email}) {$changes}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return new UserResource($user->load('department'));
    }
}