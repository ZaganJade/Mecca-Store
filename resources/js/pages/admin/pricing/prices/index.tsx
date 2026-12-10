import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AdminLayout from '@/layouts/admin-layout';
import type { AgentLevelOption, PriceListSkuRow } from '@/types/pricing';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

export default function PriceListIndex({
    skus,
    floors,
}: {
    skus: PriceListSkuRow[];
    agent_levels: AgentLevelOption[];
    floors: { retail_bps: number; agent_bps: number };
}) {
    return (
        <>
            <Head title="Harga Retail & Price List Agen" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            Harga Retail & Price List Agen
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Floor margin retail {floors.retail_bps / 100}% ·
                            Floor margin agen {floors.agent_bps / 100}%. Harga
                            agen efektif di checkout hanya untuk agen berstatus
                            active.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Link
                            href="/admin/hpp"
                            className="inline-flex items-center rounded-md border bg-background px-3 py-2 text-sm font-medium hover:bg-muted"
                        >
                            Kelola HPP
                        </Link>
                        <Link
                            href="/admin/pricing/simulator"
                            className="inline-flex items-center rounded-md border bg-background px-3 py-2 text-sm font-medium hover:bg-muted"
                        >
                            Pricing Simulator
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
                                    href={`/admin/pricing/prices/${row.id}`}
                                    className="block space-y-2 p-4 hover:bg-muted/50"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-2">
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
                                        <div className="text-right text-sm">
                                            <p className="font-semibold">
                                                Retail:{' '}
                                                {rupiah.format(
                                                    row.retail_price,
                                                )}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                HPP:{' '}
                                                {row.hpp !== null
                                                    ? rupiah.format(row.hpp)
                                                    : 'Belum ada'}
                                            </p>
                                        </div>
                                    </div>
                                    {row.agent_prices.length > 0 && (
                                        <div className="flex flex-wrap gap-2 text-xs">
                                            {row.agent_prices.map((agent) => (
                                                <span
                                                    key={agent.level_code}
                                                    className="rounded-full bg-muted px-2.5 py-0.5 text-muted-foreground"
                                                >
                                                    {agent.level_label}:{' '}
                                                    <strong className="text-foreground">
                                                        {rupiah.format(
                                                            agent.price,
                                                        )}
                                                    </strong>{' '}
                                                    (
                                                    {agent.is_override
                                                        ? 'override'
                                                        : 'default level'}
                                                    )
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

PriceListIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
