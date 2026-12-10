import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { StockOpnameDetail, StockOpnameStatus } from '@/types/inventory';

const number = new Intl.NumberFormat('id-ID');
const rupiah = new Intl.NumberFormat('id-ID');

const statusTones: Record<StockOpnameStatus, string> = {
    draft: 'bg-muted text-muted-foreground',
    submitted: 'bg-sky-100 text-sky-900',
    pending_approval: 'bg-amber-100 text-amber-900',
    applied: 'bg-emerald-100 text-emerald-900',
    rejected: 'bg-destructive/10 text-destructive',
    cancelled: 'bg-muted text-muted-foreground',
};

export default function StockOpnameShow({
    opname,
    can_decide,
}: {
    opname: StockOpnameDetail;
    can_decide: boolean;
}) {
    const [mode, setMode] = useState<'idle' | 'approve' | 'reject'>('idle');
    const form = useForm({ reason: '' });
    const errors = form.errors as Record<string, string | undefined>;

    const isDraft = opname.status === 'draft';

    const submitDecision = (event: FormEvent) => {
        event.preventDefault();

        if (mode === 'approve') {
            form.post(`/admin/inventory/opnames/${opname.id}/approve`, {
                preserveScroll: true,
            });
        }

        if (mode === 'reject') {
            form.post(`/admin/inventory/opnames/${opname.id}/reject`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <>
            <Head title={`Opname ${opname.code}`} />

            <div className="mx-auto w-full max-w-3xl space-y-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <Link
                            href="/admin/inventory/opnames"
                            className="text-sm text-muted-foreground underline"
                        >
                            Kembali ke daftar opname
                        </Link>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            {opname.code}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Dibuat {opname.creator_name ?? '-'} ·{' '}
                            {opname.created_at_display ?? '-'}
                        </p>
                    </div>
                    <span
                        className={`rounded-full px-2 py-1 text-xs font-medium ${statusTones[opname.status]}`}
                    >
                        {opname.status_label}
                    </span>
                </div>

                {opname.notes && (
                    <p className="rounded-2xl border bg-card p-3 text-sm shadow-card">
                        {opname.notes}
                    </p>
                )}

                {opname.decision_reason && (
                    <p className="rounded-2xl border bg-card p-3 text-sm shadow-card">
                        <span className="text-muted-foreground">Alasan: </span>
                        {opname.decision_reason}
                    </p>
                )}

                <div className="grid gap-2 rounded-2xl border bg-card p-4 text-sm shadow-card sm:grid-cols-2">
                    <p>
                        Total selisih:{' '}
                        <strong>{number.format(opname.variance_total)}</strong>{' '}
                        pcs
                    </p>
                    <p>
                        Nilai selisih:{' '}
                        <strong>
                            Rp{rupiah.format(opname.variance_value_total)}
                        </strong>
                    </p>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="p-3 font-medium">SKU</th>
                                <th className="p-3 font-medium">Sistem</th>
                                <th className="p-3 font-medium">Fisik</th>
                                <th className="p-3 font-medium">Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            {opname.lines.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="p-6 text-center text-muted-foreground"
                                    >
                                        Belum ada baris hitung.
                                    </td>
                                </tr>
                            ) : (
                                opname.lines.map((line) => (
                                    <tr key={line.id} className="border-t">
                                        <td className="p-3">
                                            <p className="font-medium">
                                                {line.sku ?? '-'}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {line.product_name ?? '-'}
                                            </p>
                                        </td>
                                        <td className="p-3">
                                            {number.format(line.system_on_hand)}
                                        </td>
                                        <td className="p-3">
                                            {number.format(
                                                line.counted_on_hand,
                                            )}
                                        </td>
                                        <td className="p-3">
                                            <span
                                                className={
                                                    line.variance === 0
                                                        ? 'text-muted-foreground'
                                                        : 'font-medium'
                                                }
                                            >
                                                {line.variance > 0 ? '+' : ''}
                                                {number.format(line.variance)}
                                            </span>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                {isDraft && (
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.post(
                                `/admin/inventory/opnames/${opname.id}/submit`,
                                { preserveScroll: true },
                            );
                        }}
                    >
                        <Button type="submit" disabled={form.processing}>
                            Ajukan opname
                        </Button>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Selisih dihitung ulang terhadap saldo terkini saat
                            diajukan.
                        </p>
                    </form>
                )}

                {can_decide && mode === 'idle' && (
                    <div className="flex flex-wrap gap-2">
                        <Button onClick={() => setMode('approve')}>
                            Terapkan penyesuaian
                        </Button>
                        <Button
                            variant="destructive"
                            onClick={() => setMode('reject')}
                        >
                            Tolak opname
                        </Button>
                    </div>
                )}

                {can_decide && mode !== 'idle' && (
                    <form
                        onSubmit={submitDecision}
                        className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                    >
                        <p className="font-medium">
                            {mode === 'approve'
                                ? 'Terapkan opname ini?'
                                : 'Tolak opname ini?'}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {mode === 'approve'
                                ? 'Saldo stok akan disesuaikan lewat movement ADJUST untuk setiap selisih.'
                                : 'Saldo tidak berubah. Alasan wajib diisi untuk catatan audit.'}
                        </p>
                        <div className="grid gap-1.5">
                            <Label htmlFor="reason">
                                {mode === 'approve'
                                    ? 'Catatan (opsional)'
                                    : 'Alasan penolakan'}
                            </Label>
                            <Input
                                id="reason"
                                value={form.data.reason}
                                onChange={(e) =>
                                    form.setData('reason', e.target.value)
                                }
                            />
                            {errors.reason && (
                                <p className="text-sm text-destructive">
                                    {errors.reason}
                                </p>
                            )}
                        </div>
                        <div className="flex gap-2">
                            <Button type="submit" disabled={form.processing}>
                                Konfirmasi
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={() => setMode('idle')}
                            >
                                Batal
                            </Button>
                        </div>
                    </form>
                )}
            </div>
        </>
    );
}
