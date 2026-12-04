<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\DeleteProductMedia;
use App\Modules\Catalog\Actions\ReorderProductMedia;
use App\Modules\Catalog\Actions\StoreProductMedia;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Http\Requests\ReorderProductMediaRequest;
use App\Modules\Catalog\Http\Requests\StoreProductMediaRequest;
use Illuminate\Http\RedirectResponse;
<<<<<<< HEAD
=======
use Illuminate\Http\Request;
>>>>>>> origin/main
use Illuminate\Http\UploadedFile;

class ProductMediaController extends Controller
{
    public function store(StoreProductMediaRequest $request, Product $product, StoreProductMedia $action): RedirectResponse
    {
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        $altText = trim($request->string('alt_text')->toString());

<<<<<<< HEAD
        $action->handle($product, $file, $altText === '' ? null : $altText);
=======
        $action->handle($request->user(), $product, $file, $altText === '' ? null : $altText);
>>>>>>> origin/main

        return back()->with('success', 'Media berhasil diunggah.');
    }

    public function reorder(ReorderProductMediaRequest $request, Product $product, ReorderProductMedia $action): RedirectResponse
    {
        $ids = array_map('intval', (array) $request->input('ids', []));
        $owned = ProductMedia::query()
            ->where('product_id', $product->id)
            ->whereIn('id', $ids)
            ->count();

        abort_unless($owned === count($ids), 404);

        $action->handle($product->id, $ids);

        return back()->with('success', 'Urutan media diperbarui.');
    }

<<<<<<< HEAD
    public function destroy(Product $product, ProductMedia $media, DeleteProductMedia $action): RedirectResponse
    {
        abort_unless($media->product_id === $product->id, 404);

        $action->handle($media);
=======
    public function destroy(Request $request, Product $product, ProductMedia $media, DeleteProductMedia $action): RedirectResponse
    {
        abort_unless($media->product_id === $product->id, 404);

        $action->handle($request->user(), $media);
>>>>>>> origin/main

        return back()->with('success', 'Media dihapus.');
    }
}
