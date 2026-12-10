import { Head, Link, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    CategoryOption,
    CategoryStatusOption,
    CatalogStatus,
    Product,
} from '@/types/catalog';

export default function ProductForm({
    product,
    categories,
    statuses,
}: {
    product: Product | null;
    categories: CategoryOption[];
    statuses: CategoryStatusOption[];
}) {
    const { data, setData, post, put, processing, errors } = useForm<{
        category_id: number | '';
        name: string;
        description: string;
        status: CatalogStatus;
    }>({
        category_id: product?.category_id ?? categories[0]?.id ?? '',
        name: product?.name ?? '',
        description: product?.description ?? '',
        status: product?.status ?? 'active',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (product) {
            put(`/admin/products/${product.id}`);
            return;
        }

        post('/admin/products');
    };

    return (
        <>
            <Head title={product ? 'Ubah produk' : 'Tambah produk'} />

            <div className="mx-auto w-full max-w-xl space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        {product ? 'Ubah produk' : 'Tambah produk'}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        SKU, harga, dan media dikelola pada story 2.2.
                    </p>
                </div>

                {categories.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-6 text-sm">
                        Buat kategori terlebih dahulu sebelum menambah produk.
                    </div>
                ) : (
                    <form
                        onSubmit={submit}
                        className="space-y-4 rounded-2xl border bg-card p-4 shadow-card"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="category_id">Kategori</Label>
                            <select
                                id="category_id"
                                value={data.category_id}
                                onChange={(event) =>
                                    setData(
                                        'category_id',
                                        Number(event.target.value),
                                    )
                                }
                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                required
                            >
                                {categories.map((category) => (
                                    <option
                                        key={category.id}
                                        value={category.id}
                                    >
                                        {category.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.category_id} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="name">Nama produk</Label>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(event) =>
                                    setData('name', event.target.value)
                                }
                                required
                                maxLength={160}
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="description">Deskripsi</Label>
                            <textarea
                                id="description"
                                value={data.description}
                                onChange={(event) =>
                                    setData('description', event.target.value)
                                }
                                rows={4}
                                maxLength={5000}
                                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                            />
                            <InputError message={errors.description} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="status">Status publikasi</Label>
                            <select
                                id="status"
                                value={data.status}
                                onChange={(event) =>
                                    setData(
                                        'status',
                                        event.target.value as CatalogStatus,
                                    )
                                }
                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                            >
                                {statuses.map((status) => (
                                    <option
                                        key={status.value}
                                        value={status.value}
                                    >
                                        {status.label}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.status} />
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button type="submit" disabled={processing}>
                                {product ? 'Simpan perubahan' : 'Simpan produk'}
                            </Button>
                            <Button asChild type="button" variant="ghost">
                                <Link href="/admin/products">Batal</Link>
                            </Button>
                        </div>
                    </form>
                )}
            </div>
        </>
    );
}
