import { Head, Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { formatRupiah } from '@/components/order/format';
import VoucherForm from '@/components/promotion/voucher-form';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';
import type {
    Voucher,
    VoucherListProps,
    VoucherOption,
} from '@/types/promotion';

const statusClasses: Record<Voucher['status'], string> = {
    active: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
    scheduled:
        'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    expired: 'bg-muted text-muted-foreground',
    inactive: 'bg-muted text-muted-foreground',
};

function targetSummary(
    voucher: Voucher,
    products: VoucherOption[],
    categories: VoucherOption[],
): string {
    if (voucher.targets.length === 0) {
        return 'Semua produk';
    }

    return voucher.targets
        .map((target) => {
            const pool =
                target.target_type === 'product' ? products : categories;
            const option = pool.find((item) => item.id === target.target_id);

            return option?.name ?? `#${target.target_id}`;
        })
        .join(', ');
}

export default function VoucherIndex({
    vouchers,
    products,
    categories,
    defaults,
}: VoucherListProps) {
    const { flash } = usePage<{
        flash?: { status?: string | null };
    }>().props;

    return (
        <>
            <Head title="Voucher & Subsidi Ongkir" />

            <div className="mx-auto max-w-4xl space-y-6">
                <div className="space-y-1">
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Voucher & Subsidi Ongkir
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Atur periode, kuota, minimum belanja, dan target produk
                        atau kategori. Aturan stacking saat checkout: maksimal{' '}
                        {defaults.max_vouchers.item} voucher diskon item +{' '}
                        {defaults.max_vouchers.free_shipping} voucher subsidi
                        ongkir per order (setting{' '}
                        <code>promo.max_vouchers</code>).
                    </p>
                </div>

                {flash?.status && (
                    <Alert>
                        <AlertDescription>{flash.status}</AlertDescription>
                    </Alert>
                )}

                <section id="create-voucher" className="space-y-3">
                    <h2 className="font-semibold">Buat voucher baru</h2>
                    <VoucherForm
                        action="/admin/vouchers"
                        method="post"
                        submitLabel="Buat voucher"
                        products={products}
                        categories={categories}
                        defaults={defaults}
                    />
                </section>

                <section className="space-y-3">
                    <h2 className="font-semibold">
                        Daftar voucher ({vouchers.total})
                    </h2>

                    {vouchers.data.length === 0 ? (
                        <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                            Belum ada voucher. Buat voucher pertama di form
                            atas.
                        </div>
                    ) : (
                        <ul className="divide-y rounded-2xl border bg-card shadow-card">
                            {vouchers.data.map((voucher) => (
                                <li key={voucher.id} className="space-y-3 p-4">
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <div className="min-w-0">
                                            <p className="font-medium">
                                                {voucher.name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                <code>{voucher.code}</code> -{' '}
                                                {voucher.type_label}
                                            </p>
                                        </div>
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${statusClasses[voucher.status]}`}
                                        >
                                            {voucher.status_label}
                                        </span>
                                    </div>

                                    <dl className="grid gap-2 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                        <div>
                                            <dt className="text-xs text-muted-foreground">
                                                {voucher.type ===
                                                'free_shipping'
                                                    ? 'Plafon subsidi'
                                                    : 'Potongan'}
                                            </dt>
                                            <dd className="font-medium">
                                                {formatRupiah(voucher.value)}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-xs text-muted-foreground">
                                                Minimum belanja
                                            </dt>
                                            <dd>
                                                {formatRupiah(
                                                    voucher.min_spend,
                                                )}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-xs text-muted-foreground">
                                                Kuota total / pengguna
                                            </dt>
                                            <dd>
                                                {voucher.total_quota} /{' '}
                                                {voucher.per_user_quota}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-xs text-muted-foreground">
                                                Periode
                                            </dt>
                                            <dd>
                                                {voucher.starts_at} -{' '}
                                                {voucher.ends_at}
                                            </dd>
                                        </div>
                                    </dl>

                                    <p className="text-sm">
                                        <span className="text-muted-foreground">
                                            Target:{' '}
                                        </span>
                                        {targetSummary(
                                            voucher,
                                            products,
                                            categories,
                                        )}
                                    </p>

                                    <div className="flex flex-wrap gap-2">
                                        <Button variant="outline" asChild>
                                            <Link
                                                href={`/admin/vouchers/${voucher.id}/edit`}
                                            >
                                                Edit voucher
                                            </Link>
                                        </Button>
                                        <Button
                                            variant="outline"
                                            onClick={() =>
                                                router.patch(
                                                    `/admin/vouchers/${voucher.id}/active`,
                                                    {
                                                        is_active:
                                                            !voucher.is_active,
                                                    },
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            {voucher.is_active
                                                ? 'Nonaktifkan'
                                                : 'Aktifkan'}
                                        </Button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}

                    <nav className="flex gap-4" aria-label="Halaman voucher">
                        {vouchers.prev_page_url && (
                            <Link href={vouchers.prev_page_url}>
                                Sebelumnya
                            </Link>
                        )}
                        {vouchers.next_page_url && (
                            <Link href={vouchers.next_page_url}>
                                Berikutnya
                            </Link>
                        )}
                    </nav>
                </section>
            </div>
        </>
    );
}

VoucherIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
