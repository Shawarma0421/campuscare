<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    // GET /api/v1/categories (public; admins can add ?include_inactive=1)
    public function index(Request $request): AnonymousResourceCollection
    {
        $includeInactive = $request->boolean('include_inactive')
            && $request->user('sanctum')?->isAdmin();

        $categories = Category::query()
            ->when(! $includeInactive, fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }

    // POST /api/v1/categories (admin)
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated())->refresh();

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    // PUT/PATCH /api/v1/categories/{category} (admin)
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return new CategoryResource($category);
    }

    // DELETE /api/v1/categories/{category} (admin)
    public function destroy(Category $category): JsonResponse|Response
    {
        // Issues point to their category, so a used category can't be deleted, only deactivated
        if ($category->issues()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'This category is used by existing issues. Deactivate it instead (is_active = false).',
            ], 409);
        }

        $category->delete();

        return response()->noContent();
    }
}
