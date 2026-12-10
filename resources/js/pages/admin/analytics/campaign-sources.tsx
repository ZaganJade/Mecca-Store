import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import type { CampaignSourceRow } from '@/types/analytics';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const number = new Intl.NumberFormat('id-ID');
const percent = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 1,
});

export default function CampaignSourceReport({
    period,
    totals,
    sources,
}: {
    period: { from: string; to: string };
    totals: { orders: number; revenue: number };
    sources: CampaignSourceRow[];
}) {
    const [range, setRange] = useState(period);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get('/admin/analytics/campaign-sources', range, {
            preserveState: true,
        });
    };

    return (
        <>
            <Head title="Sumber campaign" />

            <div className="space-y-4">
                <div className="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                    <div>
                        <Link
                            href="/admin/analytics"
                            className="text-sm font-medium underline"
                        >
                            Kembali ke dashboard
                        </Link>
                        <h1 className="mt-1 text-2xl font-medium md:text-3xl">
                            Sumber campaign
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {period.from} sampai {period.to} (WIB)
                        </p>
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
                    aria-label="Ringkasan sumber campaign"
                    className="grid grid-cols-1 gap-3 min-[360px]:grid-cols-2"
                >
                    <div className="rounded-2xl border bg-card p-4 shadow-card">
                        <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            Order diakui
                        </p>
                        <p className="mt-1 text-xl font-semibold [overflow-wrap:anywhere] tabular-nums">
                            {number.format(totals.orders)}
                        </p>
                    </div>
                    <div className="rounded-2xl border bg-card p-4 shadow-card">
                        <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            Omzet
                        </p>
                        <p className="mt-1 text-xl font-semibold [overflow-wrap:anywhere] tabular-nums">
                            {rupiah.format(totals.revenue)}
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Tanpa ongkir
                        </p>
                    </div>
                </section>

                <section className="rounded-2xl border bg-card p-4 shadow-card">
                    <h2 className="text-sm font-semibold">Per sumber</h2>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Order tanpa parameter UTM atau attribution masuk
                        kelompok Direct/Unknown (BRULE-24).
                    </p>

                    {sources.length === 0 ? (
                        <p className="mt-3 text-sm text-muted-foreground">
                            Belum ada order diakui di periode ini.
                        </p>
                    ) : (
                        <>
                            <ul className="mt-3 space-y-3">
                                {sources.map((source) => (
                                    <li key={source.source}>
                                        <div className="flex items-baseline justify-between gap-2 text-sm">
                                            <span className="font-medium">
                                                {source.source}
                                            </span>
                                            <span className="text-muted-foreground">
                                                {percent.format(
                                                    source.revenue_share_bps /
                                                        100,
                                                )}
                                                %
                                            </span>
                                        </div>
                                        <div
                                            className="mt-1 h-2 overflow-hidden rounded-full bg-muted"
                                            role="presentation"
                                        >
                                            <div
                                                className="h-full rounded-full bg-primary"
                                                style={{
                                                    width: `${Math.min(100, source.revenue_share_bps / 100)}%`,
                                                }}
                                            />
                                        </div>
                                    </li>
                                ))}
                            </ul>

                            <table className="mt-4 w-full text-sm">
                                <thead className="text-left text-xs text-muted-foreground">
                                    <tr>
                                        <th className="py-2 font-medium">
                                            Sumber
                                        </th>
                                        <th className="py-2 text-right font-medium">
                                            Order
                                        </th>
                                        <th className="hidden py-2 text-right font-medium sm:table-cell">
                                            Omzet
                                        </th>
                                        <th className="hidden py-2 text-right font-medium sm:table-cell">
                                            Porsi omzet
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {sources.map((source) => (
                                        <tr key={source.source}>
                                            <td className="py-2">
                                                <p className="font-medium">
                                                    {source.source}
                                                </p>
                                                {source.direct_unknown && (
                                                    <p className="text-xs text-muted-foreground">
                                                        Tanpa parameter
                                                    </p>
                                                )}
                                            </td>
                                            <td className="py-2 text-right">
                                                {number.format(source.orders)}
                                            </td>
                                            <td className="hidden py-2 text-right sm:table-cell">
                                                {rupiah.format(source.revenue)}
                                            </td>
                                            <td className="hidden py-2 text-right sm:table-cell">
                                                {percent.format(
                                                    source.revenue_share_bps /
                                                        100,
                                                )}
                                                %
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </>
                    )}
                </section>
            </div>
        </>
    );
}

CampaignSourceReport.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
