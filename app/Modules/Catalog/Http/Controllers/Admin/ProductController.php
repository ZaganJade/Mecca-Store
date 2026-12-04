<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Actions\DeactivateProduct;
use App\Modules\Catalog\Actions\UpdateProduct;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Http\Requests\StoreProductRequest;
use App\Modules\Catalog\Http\Requests\UpdateProductRequest;
use App\Modules\Catalog\Http\Resources\ProductResource;
use Illuminate\Http\RedirectResponse;
<<<<<<< HEAD
=======
use Illuminate\Http\Request;
>>>>>>> origin/main
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        $products = Product::query()
            ->with('category')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/catalog/products/index', [
            'products' => ProductResource::collection($products)->resolve(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/catalog/products/form', [
            'product' => null,
            'categories' => $this->categories(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(StoreProductRequest $request, CreateProduct $action): RedirectResponse
    {
<<<<<<< HEAD
        $action->handle($request->validated());
=======
        $action->handle($request->user(), $request->validated());
>>>>>>> origin/main

        return to_route('admin.products.index')->with('success', 'Produk berhasil dibuat.');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('admin/catalog/products/form', [
            'product' => (new ProductResource($product->load('category')))->resolve(),
            'categories' => $this->categories(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product, UpdateProduct $action): RedirectResponse
    {
<<<<<<< HEAD
        $action->handle($product, $request->validated());
=======
        $action->handle($request->user(), $product, $request->validated());
>>>>>>> origin/main

        return to_route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

<<<<<<< HEAD
    public function deactivate(Product $product, DeactivateProduct $action): RedirectResponse
    {
        $action->handle($product);
=======
    public function deactivate(Request $request, Product $product, DeactivateProduct $action): RedirectResponse
    {
        $action->handle($request->user(), $product);
>>>>>>> origin/main

        return back()->with('success', 'Produk dinonaktifkan.');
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

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function categories(): array
    {
        return Category::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
            ])
            ->all();
    }
}
