<?php

namespace App\Modules\Catalog\Http\Controllers\Web\Admin;

use App\Modules\Catalog\Http\Requests\AdminReferenceIndexRequest;
use App\Modules\Catalog\Http\Requests\SaveCategoryRequest;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CategoryService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categoryService) {}

    public function index(AdminReferenceIndexRequest $request): View
    {
        return view('catalog::admin.categories.index', [
            'items' => $this->categoryService->paginateForAdmin($request->search()),
        ]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $this->categoryService->create($request->categoryData());

        return redirect()->route('catalog.admin.categories.index')->with('status', 'Kategori ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('catalog::admin.categories.edit', ['category' => $category]);
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categoryService->update($category, $request->categoryData());

        return redirect()->route('catalog.admin.categories.index')->with('status', 'Kategori diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->categoryService->delete($category);

        return redirect()->route('catalog.admin.categories.index')->with('status', 'Kategori dihapus.');
    }
}
