<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\CreateProductVariant;
use App\Modules\Catalog\Actions\DeactivateProductVariant;
use App\Modules\Catalog\Actions\UpdateProductVariant;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Catalog\Http\Requests\StoreProductVariantRequest;
use App\Modules\Catalog\Http\Requests\UpdateProductVariantRequest;
use App\Modules\Catalog\Http\Resources\ProductMediaResource;
use App\Modules\Catalog\Http\Resources\ProductResource;
use App\Modules\Catalog\Http\Resources\ProductVariantResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductVariantController extends Controller
{
    public function index(Product $product): Response
    {
        return Inertia::render('admin/catalog/products/manage', [
            'product' => (new ProductResource($product->load('category')))->resolve(),
            'variants' => ProductVariantResource::collection($product->variants()->get())->resolve(),
            'media' => ProductMediaResource::collection($product->media()->get())->resolve(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(StoreProductVariantRequest $request, Product $product, CreateProductVariant $action): RedirectResponse
    {
        $action->handle($request->user(), $product->id, $request->validated());

        return back()->with('success', 'Varian berhasil ditambahkan.');
    }

    public function update(
        UpdateProductVariantRequest $request,
        Product $product,
        ProductVariant $variant,
        UpdateProductVariant $action,
    ): RedirectResponse {
        abort_unless($variant->product_id === $product->id, 404);

        $action->handle($request->user(), $variant, $request->validated());

        return back()->with('success', 'Varian berhasil diperbarui.');
    }

    public function deactivate(Request $request, Product $product, ProductVariant $variant, DeactivateProductVariant $action): RedirectResponse
    {
        abort_unless($variant->product_id === $product->id, 404);

        $action->handle($request->user(), $variant);

        return back()->with('success', 'Varian dinonaktifkan.');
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
