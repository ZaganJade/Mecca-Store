import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    CatalogStatus,
    CategoryStatusOption,
    Product,
    ProductMedia,
    ProductVariant,
} from '@/types/catalog';

type VariantForm = {
    sku: string;
    size: string;
    color: string;
    weight_gram: number;
    price_retail: number;
    status: CatalogStatus;
};

const emptyForm: VariantForm = {
    sku: '',
    size: '',
    color: '',
    weight_gram: 0,
    price_retail: 0,
    status: 'active',
};

const rupiah = new Intl.NumberFormat('id-ID');

export default function ManageProduct({
    product,
    variants,
    media,
    statuses,
}: {
    product: Product;
    variants: ProductVariant[];
    media: ProductMedia[];
    statuses: CategoryStatusOption[];
}) {
    const [editing, setEditing] = useState<ProductVariant | null>(null);
    const { data, setData, post, put, processing, errors, reset } =
        useForm<VariantForm>(emptyForm);
    const mediaForm = useForm<{ file: File | null; alt_text: string }>({
        file: null,
        alt_text: '',
    });

    const startEdit = (variant: ProductVariant) => {
        setEditing(variant);
        setData({
            sku: variant.sku,
            size: variant.size ?? '',
            color: variant.color ?? '',
            weight_gram: variant.weight_gram,
            price_retail: variant.price_retail,
            status: variant.status,
        });
    };

    const cancelEdit = () => {
        setEditing(null);
        reset();
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (editing) {
            put(`/admin/products/${product.id}/variants/${editing.id}`, {
                onSuccess: cancelEdit,
            });
            return;
        }

        post(`/admin/products/${product.id}/variants`, {
            onSuccess: () => reset(),
        });
    };

    const uploadMedia = (event: React.FormEvent) => {
        event.preventDefault();
        mediaForm.post(`/admin/products/${product.id}/media`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => mediaForm.reset(),
        });
    };

    const moveMedia = (index: number, direction: -1 | 1) => {
        const next = [...media];
        const target = index + direction;
        const current = next[index];
        const other = next[target];

        if (!current || !other) {
            return;
        }

        next[index] = other;
        next[target] = current;

        router.patch(
            `/admin/products/${product.id}/media/reorder`,
            { ids: next.map((item) => item.id) },
            { preserveScroll: true },
        );
    };

    const deleteMedia = (item: ProductMedia) => {
        if (window.confirm('Hapus media ini?')) {
            router.delete(`/admin/products/${product.id}/media/${item.id}`, {
                preserveScroll: true,
            });
        }
    };

    const deactivate = (variant: ProductVariant) => {
        if (window.confirm(`Nonaktifkan SKU ${variant.sku}?`)) {
            router.patch(
                `/admin/products/${product.id}/variants/${variant.id}/deactivate`,
            );
        }
    };

    return (
        <>
            <Head title={`Kelola ${product.name}`} />

            <div className="space-y-4">
                <div>
                    <Button asChild size="sm" variant="ghost" className="-ml-2">
                        <Link href="/admin/products">Kembali ke produk</Link>
                    </Button>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        {product.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {product.category_name ?? 'Tanpa kategori'} ·{' '}
                        {product.status_label}
                    </p>
                </div>

                {variants.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-6 text-sm text-muted-foreground">
                        Belum ada varian. Tambahkan SKU pertama.
                    </div>
                ) : (
                    <ul className="space-y-2">
                        {variants.map((variant) => (
                            <li
                                key={variant.id}
                                className="rounded-2xl border bg-card p-4 shadow-card"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p className="font-mono font-medium">
                                            {variant.sku}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {variant.size ?? '-'} /{' '}
                                            {variant.color ?? '-'} ·{' '}
                                            {variant.weight_gram} g · Rp
                                            {rupiah.format(
                                                variant.price_retail,
                                            )}
                                        </p>
                                    </div>
                                    <span className="text-xs">
                                        {variant.status_label}
                                    </span>
                                </div>
                                <div className="mt-3 flex gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => startEdit(variant)}
                                    >
                                        Ubah
                                    </Button>
                                    {variant.status === 'active' && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => deactivate(variant)}
                                        >
                                            Nonaktifkan
                                        </Button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <section className="space-y-3 rounded-2xl border bg-card p-4 shadow-card">
                    <h2 className="font-medium">Media produk</h2>
                    <p className="text-xs text-muted-foreground">
                        JPEG, PNG, atau WebP. Maksimal 5 MB per file. Urutan
                        pertama menjadi gambar utama.
                    </p>

                    {media.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Belum ada media.
                        </p>
                    ) : (
                        <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            {media.map((item, index) => (
                                <li
                                    key={item.id}
                                    className="overflow-hidden rounded-lg border"
                                >
                                    <img
                                        src={item.url}
                                        alt={item.alt_text ?? product.name}
                                        className="aspect-square w-full object-cover"
                                    />
                                    <div className="space-y-1 p-2">
                                        <p className="truncate text-xs text-muted-foreground">
                                            {item.alt_text ?? 'Tanpa alt text'}
                                        </p>
                                        <div className="flex flex-wrap gap-1">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                disabled={index === 0}
                                                onClick={() =>
                                                    moveMedia(index, -1)
                                                }
                                            >
                                                Naik
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                disabled={
                                                    index === media.length - 1
                                                }
                                                onClick={() =>
                                                    moveMedia(index, 1)
                                                }
                                            >
                                                Turun
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    deleteMedia(item)
                                                }
                                            >
                                                Hapus
                                            </Button>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}

                    <form
                        onSubmit={uploadMedia}
                        className="grid gap-2 sm:grid-cols-[1fr_1fr_auto]"
                    >
                        <Input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) =>
                                mediaForm.setData(
                                    'file',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            required
                        />
                        <Input
                            value={mediaForm.data.alt_text}
                            onChange={(event) =>
                                mediaForm.setData(
                                    'alt_text',
                                    event.target.value,
                                )
                            }
                            placeholder="Alt text (opsional)"
                            maxLength={160}
                        />
                        <Button
                            type="submit"
                            disabled={
                                mediaForm.processing || !mediaForm.data.file
                            }
                        >
                            Unggah
                        </Button>
                        <InputError message={mediaForm.errors.file} />
                        <InputError message={mediaForm.errors.alt_text} />
                    </form>
                </section>

                <form
                    onSubmit={submit}
                    className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                >
                    <h2 className="font-medium">
                        {editing ? `Ubah ${editing.sku}` : 'Tambah varian'}
                    </h2>

                    <div className="grid gap-2 sm:grid-cols-2">
                        <div className="grid gap-1">
                            <Label htmlFor="sku">SKU</Label>
                            <Input
                                id="sku"
                                value={data.sku}
                                onChange={(e) => setData('sku', e.target.value)}
                                required
                            />
                            <InputError message={errors.sku} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="weight_gram">Berat (gram)</Label>
                            <Input
                                id="weight_gram"
                                type="number"
                                min={1}
                                value={data.weight_gram}
                                onChange={(e) =>
                                    setData(
                                        'weight_gram',
                                        Number(e.target.value),
                                    )
                                }
                                required
                            />
                            <InputError message={errors.weight_gram} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="size">Ukuran</Label>
                            <Input
                                id="size"
                                value={data.size}
                                onChange={(e) =>
                                    setData('size', e.target.value)
                                }
                            />
                            <InputError message={errors.size} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="color">Warna</Label>
                            <Input
                                id="color"
                                value={data.color}
                                onChange={(e) =>
                                    setData('color', e.target.value)
                                }
                            />
                            <InputError message={errors.color} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="price_retail">
                                Harga retail (Rp)
                            </Label>
                            <Input
                                id="price_retail"
                                type="number"
                                min={0}
                                value={data.price_retail}
                                onChange={(e) =>
                                    setData(
                                        'price_retail',
                                        Number(e.target.value),
                                    )
                                }
                                required
                            />
                            <InputError message={errors.price_retail} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="status">Status</Label>
                            <select
                                id="status"
                                value={data.status}
                                onChange={(e) =>
                                    setData(
                                        'status',
                                        e.target.value as CatalogStatus,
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
                    </div>

                    <div className="flex gap-2">
                        <Button type="submit" disabled={processing}>
                            {editing ? 'Simpan varian' : 'Tambah varian'}
                        </Button>
                        {editing && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={cancelEdit}
                            >
                                Batal
                            </Button>
                        )}
                    </div>
                </form>
            </div>
        </>
    );
}
