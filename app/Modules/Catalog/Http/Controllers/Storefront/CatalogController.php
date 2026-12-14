<?php

namespace App\Modules\Catalog\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Domain\CatalogSearch;
use App\Modules\Catalog\Domain\CatalogSort;
use App\Modules\Catalog\Http\Requests\CatalogSearchRequest;
use App\Modules\Catalog\Http\Resources\CatalogCategoryResource;
use App\Modules\Catalog\Http\Resources\CatalogProductResource;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Katalog publik: daftar kategori, cari, filter kategori, urutan, dan pagination.
 *
 * Semua query hanya mengembalikan produk aktif (AC-2.1..AC-2.3) dan route ini
 * tidak memakai middleware auth sehingga guest dapat mengaksesnya (AC-2.7).
 */
class CatalogController extends Controller
{
    private const CRITERIA_KEYS = ['q', 'category', 'sort', 'size', 'color', 'min_price', 'max_price'];

    public function index(CatalogSearchRequest $request, ProductCatalog $catalog): Response
    {
        // Kriteria terakhir disimpan selama sesi (UC-002 pascakondisi) dan ditawarkan
        // kembali saat katalog dibuka tanpa filter; `reset` melupakannya.
        $criteria = array_filter(
            $request->safe()->only(self::CRITERIA_KEYS),
            fn (mixed $value): bool => $value !== null && $value !== '',
        );
        if ($request->has('reset')) {
            $request->session()->forget('catalog.criteria');
        } elseif ($criteria !== []) {
            $request->session()->put('catalog.criteria', $criteria);
        }
        $saved = $criteria === [] ? $request->session()->get('catalog.criteria') : null;

        $perPage = max(1, min(48, (int) config('catalog.per_page', 12)));

        $keyword = $this->nullableString($request->validated('q'));
        $category = $this->nullableString($request->validated('category'));
        $sort = CatalogSort::tryFrom((string) $request->validated('sort', '')) ?? CatalogSort::Newest;
        $page = max(1, (int) $request->validated('page', 1));

        $search = new CatalogSearch(
            keyword: $keyword,
            categorySlug: $category,
            sort: $sort,
            page: $page,
            perPage: $perPage,
            size: $this->nullableString($request->validated('size')),
            color: $this->nullableString($request->validated('color')),
            minPrice: $this->nullableInt($request->validated('min_price')),
            maxPrice: $this->nullableInt($request->validated('max_price')),
        );

        $result = $catalog->search($search);

        return Inertia::render('storefront/catalog/index', [
            'categories' => CatalogCategoryResource::collection($catalog->categories())->resolve($request),
            'products' => CatalogProductResource::collection($result->items)->resolve($request),
            'filters' => [
                'q' => $search->keyword,
                'category' => $search->categorySlug,
                'sort' => $search->sort->value,
                'size' => $search->size,
                'color' => $search->color,
                'min_price' => $search->minPrice,
                'max_price' => $search->maxPrice,
            ],
            'attribute_options' => $catalog->attributeOptions(),
            'saved_criteria' => is_array($saved) ? $saved : null,
            'sort_options' => CatalogSort::options(),
            'pagination' => [
                'current_page' => $result->page,
                'last_page' => $result->lastPage(),
                'per_page' => $result->perPage,
                'total' => $result->total,
                'from' => $result->from(),
                'to' => $result->to(),
                'has_previous' => $result->hasPreviousPage(),
                'has_next' => $result->hasNextPage(),
            ],
        ]);
    }

    private function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
