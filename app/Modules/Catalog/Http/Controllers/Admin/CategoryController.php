<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\CreateCategory;
use App\Modules\Catalog\Actions\DeactivateCategory;
use App\Modules\Catalog\Actions\UpdateCategory;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Http\Requests\StoreCategoryRequest;
use App\Modules\Catalog\Http\Requests\UpdateCategoryRequest;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use Illuminate\Http\RedirectResponse;
<<<<<<< HEAD
=======
use Illuminate\Http\Request;
>>>>>>> origin/main
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/catalog/categories/index', [
            'categories' => CategoryResource::collection($categories)->resolve(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/catalog/categories/form', [
            'category' => null,
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(StoreCategoryRequest $request, CreateCategory $action): RedirectResponse
    {
<<<<<<< HEAD
        $action->handle($request->validated());
=======
        $action->handle($request->user(), $request->validated());
>>>>>>> origin/main

        return to_route('admin.categories.index')->with('success', 'Kategori berhasil dibuat.');
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('admin/catalog/categories/form', [
            'category' => (new CategoryResource($category))->resolve(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category, UpdateCategory $action): RedirectResponse
    {
<<<<<<< HEAD
        $action->handle($category, $request->validated());
=======
        $action->handle($request->user(), $category, $request->validated());
>>>>>>> origin/main

        return to_route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

<<<<<<< HEAD
    public function deactivate(Category $category, DeactivateCategory $action): RedirectResponse
    {
        $action->handle($category);
=======
    public function deactivate(Request $request, Category $category, DeactivateCategory $action): RedirectResponse
    {
        $action->handle($request->user(), $category);
>>>>>>> origin/main

        return back()->with('success', 'Kategori dinonaktifkan.');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function statuses(): array
    {
        return array_map(
            fn (CatalogStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
            CatalogStatus::cases(),
        );
    }
}
