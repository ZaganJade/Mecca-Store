import { Head, Link, router } from '@inertiajs/react';
import { ArrowDownRight, ArrowUpRight, ChevronRight } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';
import type {
    CampaignSource,
    Kpi,
    MetricDefinition,
    TopProduct,
} from '@/types/analytics';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const number = new Intl.NumberFormat('id-ID');
const percent = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 1,
    signDisplay: 'always',
});

function KpiCard({ kpi }: { kpi: Kpi }) {
    const up = (kpi.change_bps ?? 0) >= 0;
    const body = (
        <>
            <p className="pr-5 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {kpi.label}
            </p>
            <p className="mt-2 text-xl font-semibold tracking-tight [overflow-wrap:anywhere] tabular-nums lg:text-2xl">
                {kpi.format === 'rupiah'
                    ? rupiah.format(kpi.value)
                    : number.format(kpi.value)}
            </p>
            {kpi.change_bps !== null && (
                <p
                    className={cn(
                        'mt-1 inline-flex items-center gap-0.5 text-xs',
                        up ? 'text-emerald-700' : 'text-red-700',
                    )}
                >
                    {up ? (
                        <ArrowUpRight className="size-3.5" aria-hidden />
                    ) : (
                        <ArrowDownRight className="size-3.5" aria-hidden />
                    )}
                    {percent.format(kpi.change_bps / 100)}% vs periode
                    sebelumnya
                </p>
            )}
            {kpi.hint && (
                <p className="mt-1 text-xs text-muted-foreground">{kpi.hint}</p>
            )}
        </>
    );

    return kpi.drill_url ? (
        <Link
            href={kpi.drill_url}
            className="group lift relative block rounded-3xl border bg-card p-5 shadow-card hover:border-primary/30 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            aria-label={`${kpi.label}: lihat rincian`}
        >
            {body}
            <ChevronRight
                className="absolute top-4 right-3 size-4 text-muted-foreground group-hover:text-primary"
                aria-hidden
            />
        </Link>
    ) : (
        <div className="rounded-3xl border bg-card p-5 shadow-card">{body}</div>
    );
}

export default function AnalyticsDashboard({
    period,
    metric_definition,
    kpis,
    stock,
    returns,
    top_products,
    campaign_sources,
}: {
    period: { from: string; to: string };
    metric_definition?: MetricDefinition;
    kpis: Kpi[];
    stock: { low: number; out: number };
    returns: number | null;
    top_products: TopProduct[];
    campaign_sources: CampaignSource[];
}) {
    const [range, setRange] = useState(period);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get('/admin/analytics', range, { preserveState: true });
    };

    return (
        <>
            <Head title="Dashboard" />

            <div className="space-y-4">
                <div className="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            Ringkasan operasional
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {period.from} sampai {period.to} (WIB)
                        </p>
                        <Link
                            href="/admin/analytics/exports"
                            className="mt-1 inline-block text-sm font-medium underline"
                        >
                            Ekspor laporan CSV
                        </Link>
                    </div>
                    <form
                        onSubmit={submit}
                        className="grid grid-cols-2 items-end gap-2 sm:flex"
                    >
                        <div className="grid gap-1">
                            <Label htmlFor="from">Dari</Label>
                            <Input
                                id="from"
                                type="date"
                                value={range.from}
                                onChange={(e) =>
                                    setRange({ ...range, from: e.target.value })
                                }
                            />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="to">Sampai</Label>
                            <Input
                                id="to"
                                type="date"
                                value={range.to}
                                onChange={(e) =>
                                    setRange({ ...range, to: e.target.value })
                                }
                            />
                        </div>
                        <Button type="submit" className="col-span-2">
                            Terapkan
                        </Button>
                    </form>
                </div>

                <section
                    aria-label="Indikator utama"
                    className="stagger grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:grid-cols-3 xl:grid-cols-5"
                >
                    {kpis.map((kpi) => (
                        <KpiCard key={kpi.key} kpi={kpi} />
                    ))}
                </section>

                <div className="grid gap-4 lg:grid-cols-3">
                    <section className="rounded-2xl border bg-card p-4 shadow-card">
                        <h2 className="text-sm font-semibold">Stok</h2>
                        <dl className="mt-3 grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt className="text-muted-foreground">
                                    SKU menipis
                                </dt>
                                <dd className="text-lg font-semibold">
                                    {stock.low}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground">
                                    SKU habis
                                </dt>
                                <dd className="text-lg font-semibold">
                                    {stock.out}
                                </dd>
                            </div>
                        </dl>
                        <h2 className="mt-4 text-sm font-semibold">Retur</h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {returns === null
                                ? 'Data retur tersedia setelah modul retur aktif.'
                                : `${returns} pengajuan`}
                        </p>
                    </section>

                    <section className="rounded-2xl border bg-card p-4 shadow-card lg:col-span-2">
                        <h2 className="text-sm font-semibold">
                            Produk terlaris
                        </h2>
                        {top_products.length === 0 ? (
                            <p className="mt-3 text-sm text-muted-foreground">
                                Belum ada order diakui di periode ini.
                            </p>
                        ) : (
                            <table className="mt-2 w-full text-sm">
                                <thead className="text-left text-xs text-muted-foreground">
                                    <tr>
                                        <th className="py-2 font-medium">
                                            Produk
                                        </th>
                                        <th className="py-2 text-right font-medium">
                                            Qty
                                        </th>
                                        <th className="hidden py-2 text-right font-medium sm:table-cell">
                                            Omzet
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {top_products.map((p) => (
                                        <tr key={p.sku}>
                                            <td className="py-2">
                                                <p className="font-medium">
                                                    {p.product_name}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {p.sku}
                                                </p>
                                            </td>
                                            <td className="py-2 text-right">
                                                {number.format(p.quantity)}
                                            </td>
                                            <td className="hidden py-2 text-right sm:table-cell">
                                                {rupiah.format(p.revenue)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </section>
                </div>

                <section className="rounded-2xl border bg-card p-4 shadow-card">
                    <div className="flex items-baseline justify-between gap-2">
                        <h2 className="text-sm font-semibold">
                            Sumber campaign
                        </h2>
                        <Link
                            href="/admin/analytics/campaign-sources"
                            className="text-sm font-medium underline"
                        >
                            Laporan lengkap
                        </Link>
                    </div>
                    {campaign_sources.length === 0 ? (
                        <p className="mt-3 text-sm text-muted-foreground">
                            Belum ada data.
                        </p>
                    ) : (
                        <ul className="mt-2 divide-y text-sm">
                            {campaign_sources.map((s) => (
                                <li
                                    key={s.source}
                                    className="flex justify-between py-2"
                                >
                                    <span>{s.source}</span>
                                    <span className="text-muted-foreground">
                                        {s.orders} order ·{' '}
                                        {rupiah.format(s.revenue)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                {metric_definition && (
                    <section
                        aria-label="Definisi metrik"
                        className="rounded-xl border bg-muted/30 p-4 text-xs text-muted-foreground"
                    >
                        <p className="font-medium text-foreground">
                            Definisi metrik ({metric_definition.timezone})
                        </p>
                        <ul className="mt-1 list-disc space-y-0.5 pl-4">
                            <li>{metric_definition.recognition_basis}</li>
                            <li>{metric_definition.shipping_treatment}</li>
                            <li>{metric_definition.refund_treatment}</li>
                            <li>{metric_definition.disclaimer}</li>
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

AnalyticsDashboard.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
