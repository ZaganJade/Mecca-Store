import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ContentPage = {
    id: number;
    slug: string;
    title: string;
    body: string;
    is_published: boolean;
    sort_order: number;
    updated_at_display: string | null;
};

const textareaClass =
    'w-full rounded-md border bg-background px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

/** Editor satu halaman; aksi AKS-10 dikonfirmasi sebelum disimpan. */
function PageForm({ page }: { page?: ContentPage }) {
    const isNew = page === undefined;
    const form = useForm({
        slug: page?.slug ?? '',
        title: page?.title ?? '',
        body: page?.body ?? '',
        is_published: page?.is_published ?? true,
        sort_order: page?.sort_order ?? 0,
    });
    const id = page?.id ?? 'new';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const label = form.data.title || form.data.slug;
        if (
            !window.confirm(
                `${isNew ? 'Buat' : 'Simpan perubahan'} halaman "${label}"? ${form.data.is_published ? 'Halaman langsung tampil di toko.' : 'Halaman disembunyikan dari toko.'}`,
            )
        ) {
            return;
        }
        if (isNew) {
            form.post('/admin/content', {
                preserveScroll: true,
                onSuccess: () => form.reset(),
            });
        } else {
            form.put(`/admin/content/${page.id}`, { preserveScroll: true });
        }
    };

    return (
        <form
            onSubmit={submit}
            className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="font-medium">
                    {isNew ? 'Halaman baru' : `/pages/${page.slug}`}
                </h2>
                {!isNew && page.updated_at_display && (
                    <span className="text-xs text-muted-foreground">
                        Diperbarui {page.updated_at_display} WIB
                    </span>
                )}
            </div>
            <div className="grid gap-3 sm:grid-cols-[2fr_1fr]">
                {isNew && (
                    <div className="space-y-1 sm:col-span-2">
                        <Label htmlFor={`slug_${id}`}>Slug URL</Label>
                        <Input
                            id={`slug_${id}`}
                            value={form.data.slug}
                            onChange={(e) =>
                                form.setData('slug', e.target.value)
                            }
                            placeholder="mis. cara-pemesanan"
                            required
                        />
                        <InputError message={form.errors.slug} />
                    </div>
                )}
                <div className="space-y-1">
                    <Label htmlFor={`title_${id}`}>Judul</Label>
                    <Input
                        id={`title_${id}`}
                        value={form.data.title}
                        onChange={(e) => form.setData('title', e.target.value)}
                        required
                    />
                    <InputError message={form.errors.title} />
                </div>
                <div className="space-y-1">
                    <Label htmlFor={`order_${id}`}>Urutan</Label>
                    <Input
                        id={`order_${id}`}
                        type="number"
                        min={0}
                        value={form.data.sort_order}
                        onChange={(e) =>
                            form.setData('sort_order', Number(e.target.value))
                        }
                    />
                    <InputError message={form.errors.sort_order} />
                </div>
                <div className="space-y-1 sm:col-span-2">
                    <Label htmlFor={`body_${id}`}>Isi</Label>
                    <textarea
                        id={`body_${id}`}
                        rows={6}
                        className={textareaClass}
                        value={form.data.body}
                        onChange={(e) => form.setData('body', e.target.value)}
                        required
                    />
                    <p className="text-xs text-muted-foreground">
                        Teks polos; baris kosong memisahkan paragraf.
                    </p>
                    <InputError message={form.errors.body} />
                </div>
                <div className="flex items-center gap-2">
                    <Checkbox
                        id={`published_${id}`}
                        checked={form.data.is_published}
                        onCheckedChange={(checked) =>
                            form.setData('is_published', checked === true)
                        }
                    />
                    <Label htmlFor={`published_${id}`}>Tampilkan di toko</Label>
                </div>
            </div>
            <Button type="submit" disabled={form.processing}>
                {form.processing
                    ? 'Menyimpan…'
                    : isNew
                      ? 'Buat halaman'
                      : 'Simpan'}
            </Button>
        </form>
    );
}

export default function ContentPages({ pages }: { pages: ContentPage[] }) {
    return (
        <>
            <Head title="Konten toko" />
            <div className="space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Konten toko
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Profil toko dan kebijakan yang tampil di footer
                        storefront. Setiap perubahan tercatat di log aktivitas.
                    </p>
                </div>
                {pages.length === 0 && (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Belum ada halaman konten.
                    </div>
                )}
                {pages.map((page) => (
                    <PageForm
                        key={`${page.id}-${page.updated_at_display}`}
                        page={page}
                    />
                ))}
                <PageForm />
            </div>
        </>
    );
}
