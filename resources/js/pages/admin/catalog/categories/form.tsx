import { Head, Link, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    Category,
    CategoryStatusOption,
    CatalogStatus,
} from '@/types/catalog';

export default function CategoryForm({
    category,
    statuses,
}: {
    category: Category | null;
    statuses: CategoryStatusOption[];
}) {
    const { data, setData, post, put, processing, errors } = useForm<{
        name: string;
        status: CatalogStatus;
        sort_order: number;
    }>({
        name: category?.name ?? '',
        status: category?.status ?? 'active',
        sort_order: category?.sort_order ?? 0,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (category) {
            put(`/admin/categories/${category.id}`);
            return;
        }

        post('/admin/categories');
    };

    return (
        <>
            <Head title={category ? 'Ubah kategori' : 'Tambah kategori'} />

            <div className="mx-auto w-full max-w-xl space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        {category ? 'Ubah kategori' : 'Tambah kategori'}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Nama kategori dipakai di katalog storefront.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-4 rounded-2xl border bg-card p-4 shadow-card"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="name">Nama kategori</Label>
                        <Input
                            id="name"
                            value={data.name}
                            onChange={(event) =>
                                setData('name', event.target.value)
                            }
                            required
                            maxLength={120}
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="status">Status</Label>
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
                                <option key={status.value} value={status.value}>
                                    {status.label}
                                </option>
                            ))}
                        </select>
                        <InputError message={errors.status} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="sort_order">Urutan tampil</Label>
                        <Input
                            id="sort_order"
                            type="number"
                            min={0}
                            max={9999}
                            value={data.sort_order}
                            onChange={(event) =>
                                setData(
                                    'sort_order',
                                    Number(event.target.value),
                                )
                            }
                        />
                        <InputError message={errors.sort_order} />
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button type="submit" disabled={processing}>
                            {category ? 'Simpan perubahan' : 'Simpan kategori'}
                        </Button>
                        <Button asChild type="button" variant="ghost">
                            <Link href="/admin/categories">Batal</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
