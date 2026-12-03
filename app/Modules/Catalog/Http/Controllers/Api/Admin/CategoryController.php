<?php

namespace App\Modules\Catalog\Http\Controllers\Api\Admin;

use App\Modules\Catalog\Http\Requests\AdminReferenceIndexRequest;
use App\Modules\Catalog\Http\Requests\SaveCategoryRequest;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CategoryService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categoryService) {}

    public function index(AdminReferenceIndexRequest $request): AnonymousResourceCollection
    {
        return CategoryResource::collection($this->categoryService->paginateForAdmin($request->search()))
            ->additional(['message' => 'OK']);
    }

    public function store(SaveCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryService->create($request->categoryData());

        return $this->respond('Kategori ditambahkan.', $category, 201);
    }

    public function update(SaveCategoryRequest $request, Category $category): JsonResponse
    {
        return $this->respond('Kategori diperbarui.', $this->categoryService->update($category, $request->categoryData()));
    }

    public function destroy(Category $category): JsonResponse
    {
        $this->categoryService->delete($category);

        return response()->json(['message' => 'Kategori dihapus.']);
    }

    private function respond(string $message, Category $category, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message, 'data' => new CategoryResource($category)], $status);
    }
}
