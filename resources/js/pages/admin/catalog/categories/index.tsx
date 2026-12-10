import { Head, Link, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { Category } from '@/types/catalog';

export default function CategoriesIndex({
    categories,
}: {
    categories: Category[];
}) {
    const deactivate = (category: Category) => {
        if (!window.confirm(`Nonaktifkan kategori "${category.name}"?`)) {
            return;
        }

        router.patch(`/admin/categories/${category.id}/deactivate`, undefined, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Kategori" />

            <div className="space-y-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            Kategori
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Kelola kategori katalog toko.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/categories/create">
                            Tambah kategori
                        </Link>
                    </Button>
                </div>

                {categories.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Belum ada kategori. Tambahkan kategori pertama.
                    </div>
                ) : (
                    <>
                        <ul className="space-y-3 lg:hidden">
                            {categories.map((category) => (
                                <li
                                    key={category.id}
                                    className="rounded-2xl border bg-card p-4 shadow-card"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="font-medium">
                                                {category.name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {category.products_count ?? 0}{' '}
                                                produk · urutan{' '}
                                                {category.sort_order}
                                            </p>
                                        </div>
                                        <span
                                            className={
                                                category.status === 'active'
                                                    ? 'rounded-full bg-secondary px-2 py-1 text-xs'
                                                    : 'rounded-full bg-muted px-2 py-1 text-xs text-muted-foreground'
                                            }
                                        >
                                            {category.status_label}
                                        </span>
                                    </div>
                                    <div className="mt-3 flex gap-2">
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <Link
                                                href={`/admin/categories/${category.id}/edit`}
                                            >
                                                Ubah
                                            </Link>
                                        </Button>
                                        {category.status === 'active' && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    deactivate(category)
                                                }
                                            >
                                                Nonaktifkan
                                            </Button>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>

                        <div className="hidden overflow-x-auto rounded-xl border lg:block">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            Nama
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Slug
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Produk
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Urutan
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
                                    {categories.map((category) => (
                                        <tr
                                            key={category.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-3 font-medium">
                                                {category.name}
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {category.slug}
                                            </td>
                                            <td className="px-4 py-3">
                                                {category.products_count ?? 0}
                                            </td>
                                            <td className="px-4 py-3">
                                                {category.sort_order}
                                            </td>
                                            <td className="px-4 py-3">
                                                {category.status_label}
                                            </td>
                                            <td className="space-x-2 px-4 py-3 text-right">
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={`/admin/categories/${category.id}/edit`}
                                                    >
                                                        Ubah
                                                    </Link>
                                                </Button>
                                                {category.status ===
                                                    'active' && (
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() =>
                                                            deactivate(category)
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
