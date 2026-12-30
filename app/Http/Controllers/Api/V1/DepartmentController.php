<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentRequest;
use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DepartmentController extends Controller
{
    // GET /api/v1/departments (public; staff/admin can add ?with_staff=1)
    public function index(Request $request): AnonymousResourceCollection
    {
        $viewer = $request->user('sanctum');
        $withStaff = $request->boolean('with_staff') && ($viewer?->isAdmin() || $viewer?->isStaff());

        $departments = Department::query()
            ->with('head')
            ->when($withStaff, fn ($q) => $q->with([
                'users' => fn ($q) => $q->where('role', 'staff')->where('status', 'active')->orderBy('name'),
            ]))
            ->orderBy('name')
            ->get();

        return DepartmentResource::collection($departments);
    }

    // POST /api/v1/departments (admin)
    public function store(DepartmentRequest $request): JsonResponse
    {
        $department = Department::create($request->validated())->refresh();

        return (new DepartmentResource($department->load('head')))->response()->setStatusCode(201);
    }

    // PUT/PATCH /api/v1/departments/{department} (admin)
    public function update(DepartmentRequest $request, Department $department): DepartmentResource
    {
        $department->update($request->validated());

        return new DepartmentResource($department->load('head'));
    }

    // DELETE /api/v1/departments/{department} (admin)
    public function destroy(Department $department): JsonResponse|Response
    {
        if ($department->users()->exists() || $department->issues()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'This department still has staff or issues. Move them first.',
            ], 409);
        }

        $department->delete();

        return response()->noContent();
    }
}
