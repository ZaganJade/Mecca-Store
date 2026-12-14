import { Head, Link, router, usePage } from '@inertiajs/react';
import { ImageOff, Search, SlidersHorizontal } from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useMemo, useState } from 'react';
import AlertError from '@/components/alert-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { index as catalogIndex } from '@/routes/catalog';
import type {
    CatalogPageProps,
    CatalogProduct,
    CatalogSort,
} from '@/types/catalog-browse';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

type CatalogVisit = {
    q?: string;
    category?: string;
    sort?: CatalogSort;
    page?: number;
    size?: string;
    color?: string;
    min_price?: string;
    max_price?: string;
};

const selectClass =
    'h-11 w-full rounded-xl border border-input bg-card px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50';

function formatRupiah(value: number): string {
    return rupiah.format(value);
}

function ProductCard({ product }: { product: CatalogProduct }) {
    return (
        <li>
            <Link
                href={product.url}
                className="group lift flex h-full flex-col overflow-hidden rounded-3xl border bg-card text-card-foreground shadow-card hover:border-primary/25 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <div className="relative m-1.5 aspect-[4/5] overflow-hidden rounded-[1.25rem] bg-muted">
                    {product.image_url ? (
                        <img
                            src={product.image_url}
                            alt={product.name}
                            loading="lazy"
                            className="size-full object-cover transition duration-700 ease-(--ease-out-expo) group-hover:scale-[1.06]"
                        />
                    ) : (
                        <div className="flex size-full items-center justify-center text-muted-foreground">
                            <ImageOff className="size-8" aria-hidden />
                            <span className="sr-only">
                                Foto {product.name} belum tersedia
                            </span>
                        </div>
                    )}
                </div>
                <div className="flex flex-1 flex-col gap-1 px-3 pt-2 pb-3.5">
                    <p className="text-xs font-medium text-muted-foreground">
                        {product.category_name}
                    </p>
                    <h2 className="line-clamp-2 text-sm font-medium">
                        {product.name}
                    </h2>
                    <p className="mt-auto pt-1.5 text-[15px] font-normal text-primary">
                        {formatRupiah(product.price)}
                    </p>
                </div>
            </Link>
        </li>
    );
}

function ProductGridSkeleton() {
    return (
        <ul
            aria-hidden
            className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
        >
            {Array.from({ length: 6 }).map((_, index) => (
                <li
                    key={index}
                    className="overflow-hidden rounded-3xl border bg-card shadow-card"
                >
                    <div className="skeleton aspect-[4/5]" />
                    <div className="space-y-2 p-3">
                        <div className="skeleton h-3 w-1/2 rounded-md" />
                        <div className="skeleton h-4 w-4/5 rounded-md" />
                        <div className="skeleton h-4 w-2/5 rounded-md" />
                    </div>
                </li>
            ))}
        </ul>
    );
}

export default function CatalogIndex({
    categories,
    products,
    filters,
    attribute_options,
    saved_criteria,
    sort_options,
    pagination,
}: CatalogPageProps) {
    const errors = usePage().props.errors as Record<string, string> | undefined;
    const errorMessages = useMemo(() => Object.values(errors ?? {}), [errors]);

    const [query, setQuery] = useState(filters.q ?? '');
    const [category, setCategory] = useState(filters.category ?? '');
    const [sort, setSort] = useState<CatalogSort>(filters.sort);
    const [size, setSize] = useState(filters.size ?? '');
    const [color, setColor] = useState(filters.color ?? '');
    const [minPrice, setMinPrice] = useState(
        filters.min_price?.toString() ?? '',
    );
    const [maxPrice, setMaxPrice] = useState(
        filters.max_price?.toString() ?? '',
    );
    const [filterOpen, setFilterOpen] = useState(false);
    const [loading, setLoading] = useState(false);

    // Sinkronkan input dengan props server, termasuk saat tombol back browser.
    useEffect(() => {
        setQuery(filters.q ?? '');
        setCategory(filters.category ?? '');
        setSort(filters.sort);
        setSize(filters.size ?? '');
        setColor(filters.color ?? '');
        setMinPrice(filters.min_price?.toString() ?? '');
        setMaxPrice(filters.max_price?.toString() ?? '');
    }, [filters]);

    const visit = (next: CatalogVisit) => {
        const params: Record<string, string> = {};
        const q = (next.q ?? query).trim();
        const selectedCategory = next.category ?? category;
        const selectedSort = next.sort ?? sort;
        const page = next.page ?? 1;

        if (q) {
            params.q = q;
        }

        if (selectedCategory) {
            params.category = selectedCategory;
        }

        if (selectedSort !== 'newest') {
            params.sort = selectedSort;
        }

        const extra = {
            size: next.size ?? size,
            color: next.color ?? color,
            min_price: (next.min_price ?? minPrice).trim(),
            max_price: (next.max_price ?? maxPrice).trim(),
        };

        for (const [key, value] of Object.entries(extra)) {
            if (value) {
                params[key] = value;
            }
        }

        if (page > 1) {
            params.page = String(page);
        }

        // Tanpa kriteria: minta server melupakan kriteria tersimpan di sesi (UC-002).
        if (Object.keys(params).length === 0) {
            params.reset = '1';
        }

        setLoading(true);

        router.get(
            catalogIndex({ query: params }).url,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => setLoading(false),
            },
        );
    };

    const submitSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        visit({ q: query, page: 1 });
    };

    const resetFilters = () => {
        setQuery('');
        setCategory('');
        setSort('newest');
        setSize('');
        setColor('');
        setMinPrice('');
        setMaxPrice('');
        setFilterOpen(false);
        visit({
            q: '',
            category: '',
            sort: 'newest',
            size: '',
            color: '',
            min_price: '',
            max_price: '',
            page: 1,
        });
    };

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setFilterOpen(false);
        visit({ page: 1 });
    };

    const changeSort = (value: CatalogSort) => {
        setSort(value);
        visit({ sort: value, page: 1 });
    };

    const activeFilterCount = [
        filters.category,
        filters.size,
        filters.color,
        filters.min_price,
        filters.max_price,
    ].filter((value) => value !== null && value !== '').length;
    const hasActiveFilter =
        Boolean(filters.q) ||
        activeFilterCount > 0 ||
        filters.sort !== 'newest';

    return (
        <>
            <Head title="Katalog" />

            <div className="space-y-6">
                <header className="space-y-3">
                    <p className="w-fit rounded-full bg-secondary px-4 py-2 text-sm font-medium text-secondary-foreground">
                        Koleksi Mecca Store
                    </p>
                    <h1 className="reveal text-3xl font-normal text-balance sm:text-4xl">
                        Katalog Mecca Store
                    </h1>
                    <p className="max-w-2xl text-sm text-muted-foreground">
                        Temukan dress, blouse, outerwear, dan aksesoris pilihan
                        dengan bahan nyaman dan potongan yang mudah
                        dipadupadankan.
                    </p>
                </header>

                {errorMessages.length > 0 && (
                    <AlertError
                        title="Pencarian belum bisa diproses"
                        errors={errorMessages}
                    />
                )}

                <section
                    aria-label="Cari dan filter produk"
                    className="space-y-3 rounded-3xl border bg-card p-3 shadow-card sm:p-4"
                >
                    <form onSubmit={submitSearch} className="flex gap-2">
                        <label htmlFor="catalog-search" className="sr-only">
                            Cari produk
                        </label>
                        <div className="relative flex-1">
                            <Search
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden
                            />
                            <Input
                                id="catalog-search"
                                name="q"
                                type="search"
                                value={query}
                                onChange={(event) =>
                                    setQuery(event.target.value)
                                }
                                placeholder="Cari nama produk..."
                                className="pl-9"
                                autoComplete="off"
                            />
                        </div>
                        <Button type="submit" disabled={loading}>
                            {loading ? (
                                <Spinner className="size-4" />
                            ) : (
                                <Search className="size-4" aria-hidden />
                            )}
                            <span className="sr-only sm:not-sr-only">Cari</span>
                        </Button>
                    </form>

                    <div className="flex items-end gap-2">
                        <Sheet open={filterOpen} onOpenChange={setFilterOpen}>
                            <SheetTrigger asChild>
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="h-11 shrink-0"
                                >
                                    <SlidersHorizontal
                                        className="size-4"
                                        aria-hidden
                                    />
                                    Filter
                                    {activeFilterCount > 0 && (
                                        <span className="rounded-full bg-primary px-1.5 text-xs text-primary-foreground">
                                            {activeFilterCount}
                                        </span>
                                    )}
                                </Button>
                            </SheetTrigger>
                            <SheetContent
                                side="bottom"
                                className="max-h-[85vh] overflow-y-auto rounded-t-3xl"
                            >
                                <form onSubmit={applyFilters}>
                                    <SheetHeader>
                                        <SheetTitle>Filter produk</SheetTitle>
                                        <SheetDescription>
                                            Pilih kategori, ukuran, warna, atau
                                            rentang harga.
                                        </SheetDescription>
                                    </SheetHeader>
                                    <div className="grid gap-3 px-4 sm:grid-cols-2">
                                        <div className="space-y-1 sm:col-span-2">
                                            <label
                                                htmlFor="catalog-category"
                                                className="text-xs font-medium text-muted-foreground"
                                            >
                                                Kategori
                                            </label>
                                            <select
                                                id="catalog-category"
                                                value={category}
                                                onChange={(event) =>
                                                    setCategory(
                                                        event.target.value,
                                                    )
                                                }
                                                className={selectClass}
                                            >
                                                <option value="">
                                                    Semua kategori
                                                </option>
                                                {categories.map((item) => (
                                                    <option
                                                        key={item.id}
                                                        value={item.slug}
                                                    >
                                                        {item.name} (
                                                        {item.products_count})
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div className="space-y-1">
                                            <label
                                                htmlFor="catalog-size"
                                                className="text-xs font-medium text-muted-foreground"
                                            >
                                                Ukuran
                                            </label>
                                            <select
                                                id="catalog-size"
                                                value={size}
                                                onChange={(event) =>
                                                    setSize(event.target.value)
                                                }
                                                className={selectClass}
                                            >
                                                <option value="">
                                                    Semua ukuran
                                                </option>
                                                {attribute_options.sizes.map(
                                                    (item) => (
                                                        <option
                                                            key={item}
                                                            value={item}
                                                        >
                                                            {item}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        </div>
                                        <div className="space-y-1">
                                            <label
                                                htmlFor="catalog-color"
                                                className="text-xs font-medium text-muted-foreground"
                                            >
                                                Warna
                                            </label>
                                            <select
                                                id="catalog-color"
                                                value={color}
                                                onChange={(event) =>
                                                    setColor(event.target.value)
                                                }
                                                className={selectClass}
                                            >
                                                <option value="">
                                                    Semua warna
                                                </option>
                                                {attribute_options.colors.map(
                                                    (item) => (
                                                        <option
                                                            key={item}
                                                            value={item}
                                                        >
                                                            {item}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        </div>
                                        <div className="space-y-1">
                                            <label
                                                htmlFor="catalog-min-price"
                                                className="text-xs font-medium text-muted-foreground"
                                            >
                                                Harga minimum (Rp)
                                            </label>
                                            <Input
                                                id="catalog-min-price"
                                                type="number"
                                                min={0}
                                                inputMode="numeric"
                                                value={minPrice}
                                                onChange={(event) =>
                                                    setMinPrice(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="0"
                                            />
                                        </div>
                                        <div className="space-y-1">
                                            <label
                                                htmlFor="catalog-max-price"
                                                className="text-xs font-medium text-muted-foreground"
                                            >
                                                Harga maksimum (Rp)
                                            </label>
                                            <Input
                                                id="catalog-max-price"
                                                type="number"
                                                min={0}
                                                inputMode="numeric"
                                                value={maxPrice}
                                                onChange={(event) =>
                                                    setMaxPrice(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="Tanpa batas"
                                            />
                                        </div>
                                    </div>
                                    <SheetFooter className="flex-row">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            className="flex-1"
                                            onClick={resetFilters}
                                        >
                                            Reset
                                        </Button>
                                        <Button
                                            type="submit"
                                            className="flex-1"
                                        >
                                            Terapkan
                                        </Button>
                                    </SheetFooter>
                                </form>
                            </SheetContent>
                        </Sheet>

                        <div className="flex-1 space-y-1">
                            <label
                                htmlFor="catalog-sort"
                                className="text-xs font-medium text-muted-foreground"
                            >
                                Urutkan
                            </label>
                            <select
                                id="catalog-sort"
                                name="sort"
                                value={sort}
                                onChange={(event) =>
                                    changeSort(
                                        event.target.value as CatalogSort,
                                    )
                                }
                                className={selectClass}
                            >
                                {sort_options.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                        <span aria-live="polite">
                            {loading
                                ? 'Memuat produk...'
                                : `${pagination.total} produk ditemukan`}
                        </span>
                        {!hasActiveFilter && saved_criteria && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                disabled={loading}
                                className="h-7 px-2 text-xs"
                                onClick={() =>
                                    router.get(
                                        catalogIndex({
                                            query: saved_criteria,
                                        }).url,
                                    )
                                }
                            >
                                Lanjutkan pencarian terakhir
                            </Button>
                        )}
                        {hasActiveFilter && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={resetFilters}
                                disabled={loading}
                                className="h-7 px-2 text-xs"
                            >
                                Reset filter
                            </Button>
                        )}
                    </div>
                </section>

                <section
                    aria-label="Daftar produk"
                    aria-busy={loading}
                    className={cn(
                        'space-y-4 transition-opacity',
                        loading && 'opacity-60',
                    )}
                >
                    {loading && products.length === 0 ? (
                        <ProductGridSkeleton />
                    ) : products.length === 0 ? (
                        <div className="rounded-3xl border border-dashed bg-card p-6 text-center sm:p-10">
                            <div className="mx-auto flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                <SlidersHorizontal
                                    className="size-6"
                                    aria-hidden
                                />
                            </div>
                            <h2 className="mt-3 text-lg font-normal">
                                Produk tidak ditemukan
                            </h2>
                            <p className="mx-auto mt-1 max-w-md text-sm text-muted-foreground">
                                Coba ubah kata kunci, kategori, ukuran, warna,
                                atau rentang harga. Kamu juga bisa menghapus
                                semua filter untuk melihat seluruh produk aktif.
                            </p>
                            <ul className="mx-auto mt-3 max-w-md list-inside list-disc text-left text-xs text-muted-foreground">
                                <li>Periksa ejaan kata kunci pencarian.</li>
                                <li>
                                    Pilih kategori lain atau semua kategori.
                                </li>
                                <li>Longgarkan rentang harga.</li>
                                <li>Ganti urutan untuk melihat produk lain.</li>
                            </ul>
                            <Button
                                type="button"
                                onClick={resetFilters}
                                className="mt-4"
                            >
                                Reset filter
                            </Button>
                        </div>
                    ) : (
                        <ul className="stagger grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                            {products.map((product) => (
                                <ProductCard
                                    key={product.id}
                                    product={product}
                                />
                            ))}
                        </ul>
                    )}

                    {pagination.total > 0 && (
                        <nav
                            aria-label="Navigasi halaman katalog"
                            className="flex flex-col items-center justify-between gap-2 rounded-3xl border bg-card p-3 text-sm shadow-card sm:flex-row"
                        >
                            <p className="text-xs text-muted-foreground">
                                Menampilkan {pagination.from ?? 0}–
                                {pagination.to ?? 0} dari {pagination.total}{' '}
                                produk
                            </p>
                            <div className="flex items-center gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={
                                        !pagination.has_previous || loading
                                    }
                                    onClick={() =>
                                        visit({
                                            page: pagination.current_page - 1,
                                        })
                                    }
                                >
                                    Sebelumnya
                                </Button>
                                <span className="min-w-24 text-center text-xs text-muted-foreground">
                                    Halaman {pagination.current_page} dari{' '}
                                    {pagination.last_page}
                                </span>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={!pagination.has_next || loading}
                                    onClick={() =>
                                        visit({
                                            page: pagination.current_page + 1,
                                        })
                                    }
                                >
                                    Berikutnya
                                </Button>
                            </div>
                        </nav>
                    )}
                </section>
            </div>
        </>
    );
}
