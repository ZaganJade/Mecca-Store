import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AdminLayout from '@/layouts/admin-layout';
import type { HppSkuRow } from '@/types/pricing';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

function HppBadge({ row }: { row: HppSkuRow }) {
    if (row.hpp === null) {
        return (
            <span className="rounded-full bg-muted px-2 py-1 text-xs text-muted-foreground">
                Belum ada HPP
            </span>
        );
    }

    return row.is_complete ? (
        <span className="rounded-full bg-emerald-100 px-2 py-1 text-xs text-emerald-900">
            Lengkap
        </span>
    ) : (
        <span className="rounded-full bg-amber-100 px-2 py-1 text-xs text-amber-900">
            HPP incomplete
        </span>
    );
}

export default function HppIndex({ skus }: { skus: HppSkuRow[] }) {
    return (
        <>
            <Head title="HPP per SKU" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            HPP per SKU
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Komponen biaya dan versi HPP yang berlaku hari ini.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Link
                            href="/admin/pricing/simulator"
                            className="inline-flex items-center rounded-md border bg-background px-3 py-2 text-sm font-medium hover:bg-muted"
                        >
                            Pricing Simulator
                        </Link>
                        <Link
                            href="/admin/pricing/prices"
                            className="inline-flex items-center rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            Price List Retail & Agen
                        </Link>
                    </div>
                </div>

                {skus.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Belum ada SKU. Tambahkan varian produk terlebih dahulu.
                    </div>
                ) : (
                    <ul className="divide-y rounded-2xl border bg-card shadow-card">
                        {skus.map((row) => (
                            <li key={row.id}>
                                <Link
                                    href={`/admin/hpp/${row.id}`}
                                    className="flex items-center justify-between gap-3 p-4 hover:bg-muted/50"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {row.product_name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {[row.variant_label, row.sku]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    </div>
                                    <div className="shrink-0 text-right">
                                        <p className="text-sm font-medium">
                                            {row.hpp === null
                                                ? '—'
                                                : rupiah.format(row.hpp)}
                                        </p>
                                        <HppBadge row={row} />
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

HppIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
