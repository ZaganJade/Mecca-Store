import { Head, Link, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { Product } from '@/types/catalog';

export default function ProductsIndex({ products }: { products: Product[] }) {
    const deactivate = (product: Product) => {
        if (!window.confirm(`Nonaktifkan produk "${product.name}"?`)) {
            return;
        }

        router.patch(`/admin/products/${product.id}/deactivate`, undefined, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Produk" />

            <div className="space-y-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            Produk
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Master produk sebelum varian dan media ditambahkan.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/products/create">Tambah produk</Link>
                    </Button>
                </div>

                {products.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Belum ada produk. Tambahkan produk pertama.
                    </div>
                ) : (
                    <>
                        <ul className="space-y-3 md:hidden">
                            {products.map((product) => (
                                <li
                                    key={product.id}
                                    className="rounded-2xl border bg-card p-4 shadow-card"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="font-medium">
                                                {product.name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {product.category_name ??
                                                    'Tanpa kategori'}
                                            </p>
                                        </div>
                                        <span
                                            className={
                                                product.status === 'active'
                                                    ? 'rounded-full bg-secondary px-2 py-1 text-xs'
                                                    : 'rounded-full bg-muted px-2 py-1 text-xs text-muted-foreground'
                                            }
                                        >
                                            {product.status_label}
                                        </span>
                                    </div>
                                    <div className="mt-3 flex gap-2">
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <Link
                                                href={`/admin/products/${product.id}/edit`}
                                            >
                                                Ubah
                                            </Link>
                                        </Button>
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <Link
                                                href={`/admin/products/${product.id}/manage`}
                                            >
                                                Kelola varian
                                            </Link>
                                        </Button>
                                        {product.status === 'active' && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    deactivate(product)
                                                }
                                            >
                                                Nonaktifkan
                                            </Button>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>

                        <div className="hidden overflow-hidden rounded-xl border md:block">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            Nama
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Kategori
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Slug
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Status
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {products.map((product) => (
                                        <tr
                                            key={product.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-3 font-medium">
                                                {product.name}
                                            </td>
                                            <td className="px-4 py-3">
                                                {product.category_name ?? '-'}
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {product.slug}
                                            </td>
                                            <td className="px-4 py-3">
                                                {product.status_label}
                                            </td>
                                            <td className="space-x-2 px-4 py-3 text-right">
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={`/admin/products/${product.id}/edit`}
                                                    >
                                                        Ubah
                                                    </Link>
                                                </Button>
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={`/admin/products/${product.id}/manage`}
                                                    >
                                                        Kelola varian
                                                    </Link>
                                                </Button>
                                                {product.status ===
                                                    'active' && (
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() =>
                                                            deactivate(product)
                                                        }
                                                    >
                                                        Nonaktifkan
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </>
                )}
            </div>
        </>
    );
}
