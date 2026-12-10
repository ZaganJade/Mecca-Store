import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ReportExport, ReportExportStatus } from '@/types/analytics';

const number = new Intl.NumberFormat('id-ID');

const statusTones: Record<ReportExportStatus, string> = {
    queued: 'bg-muted text-muted-foreground',
    running: 'bg-sky-100 text-sky-900',
    completed: 'bg-emerald-100 text-emerald-900',
    failed: 'bg-destructive/10 text-destructive',
    expired: 'bg-muted text-muted-foreground',
};

export default function ReportExports({
    exports,
    period,
}: {
    exports: ReportExport[];
    period: { from: string; to: string } | null;
}) {
    const form = useForm({
        from: period?.from ?? '',
        to: period?.to ?? '',
        confirm_pii: false,
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/admin/analytics/exports', { preserveScroll: true });
    };

    return (
        <>
            <Head title="Ekspor laporan" />

            <div className="mx-auto w-full max-w-3xl space-y-4 p-4">
                <div>
                    <Link
                        href="/admin/analytics"
                        className="text-sm text-muted-foreground underline"
                    >
                        Kembali ke dashboard
                    </Link>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Ekspor laporan CSV
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Laporan disiapkan di latar belakang. Tautan unduh
                        berlaku terbatas dan hanya untuk Anda.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                >
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="from">Dari tanggal</Label>
                            <Input
                                id="from"
                                type="date"
                                value={form.data.from}
                                onChange={(e) =>
                                    form.setData('from', e.target.value)
                                }
                            />
                            {errors.from && (
                                <p className="text-sm text-destructive">
                                    {errors.from}
                                </p>
                            )}
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="to">Sampai tanggal</Label>
                            <Input
                                id="to"
                                type="date"
                                value={form.data.to}
                                onChange={(e) =>
                                    form.setData('to', e.target.value)
                                }
                            />
                            {errors.to && (
                                <p className="text-sm text-destructive">
                                    {errors.to}
                                </p>
                            )}
                        </div>
                    </div>

                    <label className="flex items-start gap-2 text-sm">
                        <input
                            type="checkbox"
                            className="mt-1"
                            checked={form.data.confirm_pii}
                            onChange={(e) =>
                                form.setData('confirm_pii', e.target.checked)
                            }
                        />
                        <span>
                            Saya mengerti laporan ini memuat data penjualan dan
                            hanya boleh dipakai untuk keperluan internal.
                        </span>
                    </label>
                    {errors.confirm_pii && (
                        <p className="text-sm text-destructive">
                            {errors.confirm_pii}
                        </p>
                    )}

                    <Button type="submit" disabled={form.processing}>
                        Minta ekspor
                    </Button>
                </form>

                {exports.length === 0 ? (
                    <div className="rounded-2xl border bg-card p-8 text-center shadow-card">
                        <p className="font-medium">Belum ada ekspor</p>
                        <p className="text-sm text-muted-foreground">
                            Minta ekspor pertama dengan memilih rentang tanggal.
                        </p>
                    </div>
                ) : (
                    <ul className="space-y-2">
                        {exports.map((item) => (
                            <li
                                key={item.id}
                                className="rounded-2xl border bg-card p-4 text-sm shadow-card"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <p className="font-medium">
                                        {item.period_from} — {item.period_to}
                                    </p>
                                    <span
                                        className={`rounded-full px-2 py-1 text-xs font-medium ${statusTones[item.status]}`}
                                    >
                                        {item.status_label}
                                    </span>
                                </div>
                                <p className="mt-1 text-muted-foreground">
                                    Diminta {item.requested_at_display ?? '-'}
                                    {item.status === 'completed'
                                        ? ` · ${number.format(item.rows)} baris · berlaku sampai ${item.expires_at_display ?? '-'}`
                                        : ''}
                                </p>
                                {item.failure_reason && (
                                    <p className="mt-1 text-destructive">
                                        {item.failure_reason}
                                    </p>
                                )}
                                {item.download_url && (
                                    <a
                                        href={item.download_url}
                                        className="mt-2 inline-block font-medium underline"
                                    >
                                        Unduh CSV
                                    </a>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
