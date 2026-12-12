import { Head, Link, router, usePage } from '@inertiajs/react';
import { ImageOff, Search, SlidersHorizontal } from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useMemo, useState } from 'react';
import AlertError from '@/components/alert-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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
};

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
                    <p className="mt-auto pt-1.5 text-[15px] font-semibold text-primary">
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
    sort_options,
    pagination,
}: CatalogPageProps) {
    const errors = usePage().props.errors as Record<string, string> | undefined;
    const errorMessages = useMemo(() => Object.values(errors ?? {}), [errors]);

    const [query, setQuery] = useState(filters.q ?? '');
    const [category, setCategory] = useState(filters.category ?? '');
    const [sort, setSort] = useState<CatalogSort>(filters.sort);
    const [loading, setLoading] = useState(false);

    // Sinkronkan input dengan props server, termasuk saat tombol back browser.
    useEffect(() => {
        setQuery(filters.q ?? '');
        setCategory(filters.category ?? '');
        setSort(filters.sort);
    }, [filters.q, filters.category, filters.sort]);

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

        if (page > 1) {
            params.page = String(page);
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
        visit({ q: '', category: '', sort: 'newest', page: 1 });
    };

    const changeCategory = (value: string) => {
        setCategory(value);
        visit({ category: value, page: 1 });
    };

    const changeSort = (value: CatalogSort) => {
        setSort(value);
        visit({ sort: value, page: 1 });
    };

    const hasActiveFilter =
        Boolean(filters.q) ||
        Boolean(filters.category) ||
        filters.sort !== 'newest';

    return (
        <>
            <Head title="Katalog" />

            <div className="space-y-6">
                <header className="space-y-3">
                    <p className="w-fit rounded-full bg-secondary px-4 py-2 text-sm font-medium text-secondary-foreground">
                        Koleksi Mecca Store
                    </p>
                    <h1 className="reveal text-3xl font-semibold text-balance sm:text-4xl">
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

                    <div className="grid gap-2 sm:grid-cols-2">
                        <div className="space-y-1">
                            <label
                                htmlFor="catalog-category"
                                className="text-xs font-medium text-muted-foreground"
                            >
                                Kategori
                            </label>
                            <select
                                id="catalog-category"
                                name="category"
                                value={category}
                                onChange={(event) =>
                                    changeCategory(event.target.value)
                                }
                                className="h-11 w-full rounded-xl border border-input bg-card px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                            >
                                <option value="">Semua kategori</option>
                                {categories.map((item) => (
                                    <option key={item.id} value={item.slug}>
                                        {item.name} ({item.products_count})
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="space-y-1">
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
                                className="h-11 w-full rounded-xl border border-input bg-card px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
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
                            <h2 className="mt-3 text-lg font-semibold">
                                Produk tidak ditemukan
                            </h2>
                            <p className="mx-auto mt-1 max-w-md text-sm text-muted-foreground">
                                Coba ubah kata kunci atau filter kategori. Kamu
                                juga bisa menghapus semua filter untuk melihat
                                seluruh produk aktif.
                            </p>
                            <ul className="mx-auto mt-3 max-w-md list-inside list-disc text-left text-xs text-muted-foreground">
                                <li>Periksa ejaan kata kunci pencarian.</li>
                                <li>
                                    Pilih kategori lain atau semua kategori.
                                </li>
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
