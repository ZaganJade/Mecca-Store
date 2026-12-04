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
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class ProductMediaController extends Controller
{
    public function store(StoreProductMediaRequest $request, Product $product, StoreProductMedia $action): RedirectResponse
    {
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        $altText = trim($request->string('alt_text')->toString());

        $action->handle($request->user(), $product, $file, $altText === '' ? null : $altText);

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

    public function destroy(Request $request, Product $product, ProductMedia $media, DeleteProductMedia $action): RedirectResponse
    {
        abort_unless($media->product_id === $product->id, 404);

        $action->handle($request->user(), $media);

        return back()->with('success', 'Media dihapus.');
    }
}
