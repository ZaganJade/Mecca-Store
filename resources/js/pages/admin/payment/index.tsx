import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/components/order/format';
import type {
    PaymentIndexPageProps,
    ReconciliationItemRow,
} from '@/types/payment';

const REASON_LABELS: Record<string, string> = {
    provider_paid: 'Paid di provider, belum tercatat',
    amount_mismatch: 'Nominal tidak cocok',
    late_payment: 'Pembayaran terlambat',
    reference_not_found: 'Referensi tidak ditemukan',
    cod_discrepancy: 'Selisih COD',
};

const STATUS_BADGES: Record<string, string> = {
    paid: 'bg-emerald-100 text-emerald-800',
    under_review: 'bg-amber-100 text-amber-800',
    pending: 'bg-sky-100 text-sky-800',
    failed: 'bg-red-100 text-red-800',
    expired: 'bg-neutral-200 text-neutral-700',
    cancelled: 'bg-neutral-200 text-neutral-700',
};

function money(value: number | null): string {
    return value === null ? '-' : formatRupiah(value);
}

function StatusBadge({ status }: { status: string | null }) {
    if (status === null) {
        return <span className="text-xs text-muted-foreground">-</span>;
    }

    return (
        <span
            className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${STATUS_BADGES[status] ?? 'bg-neutral-100 text-neutral-700'}`}
        >
            {status}
        </span>
    );
}

type Decision = { item: ReconciliationItemRow; markPaid: boolean } | null;

export default function PaymentIndex({
    payments,
    reconciliationItems,
    events,
    canResolve,
    filters,
    statuses,
}: PaymentIndexPageProps) {
    const { props } = usePage<{
        flash?: { success?: string };
        errors?: Record<string, string>;
    }>();
    const [decision, setDecision] = useState<Decision>(null);
    const [reason, setReason] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [loading, setLoading] = useState(false);

    const error = props.errors?.reconciliation ?? props.errors?.reason;

    function filter(status: string) {
        router.get('/admin/payments', status ? { status } : {}, {
            preserveState: true,
            replace: true,
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });
    }

    function submit(event: React.FormEvent) {
        event.preventDefault();

        if (decision === null) {
            return;
        }

        const action = decision.markPaid ? 'mark-paid' : 'resolve';
        router.post(
            `/admin/payments/reconciliation/${decision.item.id}/${action}`,
            { reason },
            {
                preserveScroll: true,
                onStart: () => setSubmitting(true),
                onSuccess: () => {
                    setDecision(null);
                    setReason('');
                },
                onFinish: () => setSubmitting(false),
            },
        );
    }

    return (
        <>
            <Head title="Payment & Rekonsiliasi" />

            <div className="mx-auto flex max-w-5xl flex-col gap-6">
                <header className="space-y-1 border-b-2 border-primary pb-4">
                    <h1 className="text-2xl font-semibold">
                        Payment & Rekonsiliasi
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Selisih provider vs internal tidak pernah ditandai paid
                        otomatis. Owner memutuskan dengan alasan yang tercatat
                        di activity log.{' '}
                        <Link
                            href="/admin/payments/cod-settlements"
                            className="font-medium text-primary underline-offset-4 hover:underline"
                        >
                            Settlement COD
                        </Link>
                    </p>
                </header>

                {props.flash?.success && (
                    <div
                        role="status"
                        className="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800"
                    >
                        {props.flash.success}
                    </div>
                )}
                {error && (
                    <div
                        role="alert"
                        className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"
                    >
                        {error}
                    </div>
                )}

                <section aria-labelledby="recon-title" className="space-y-3">
                    <h2 id="recon-title" className="text-lg font-semibold">
                        Selisih terbuka ({reconciliationItems.length})
                    </h2>

                    {reconciliationItems.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                            Tidak ada selisih terbuka. Rekonsiliasi berjalan
                            tiap jam.
                        </p>
                    ) : (
                        <ul className="space-y-3">
                            {reconciliationItems.map((item) => (
                                <li
                                    key={item.id}
                                    className="space-y-2 rounded-xl border bg-background p-4"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <p className="font-medium">
                                            {REASON_LABELS[item.reason] ??
                                                item.reason}
                                        </p>
                                        <StatusBadge
                                            status={item.payment_status}
                                        />
                                    </div>
                                    <dl className="grid grid-cols-2 gap-x-4 gap-y-1 text-sm sm:grid-cols-4">
                                        <dt className="text-muted-foreground">
                                            Order
                                        </dt>
                                        <dd>{item.order_number ?? '-'}</dd>
                                        <dt className="text-muted-foreground">
                                            Referensi
                                        </dt>
                                        <dd className="break-all">
                                            {item.provider_ref ?? '-'}
                                        </dd>
                                        <dt className="text-muted-foreground">
                                            Tagihan
                                        </dt>
                                        <dd>{money(item.expected_amount)}</dd>
                                        <dt className="text-muted-foreground">
                                            Diterima provider
                                        </dt>
                                        <dd>{money(item.received_amount)}</dd>
                                    </dl>
                                    {item.notes && (
                                        <p className="text-sm text-muted-foreground">
                                            {item.notes}
                                        </p>
                                    )}

                                    {canResolve &&
                                        item.reason !== 'cod_discrepancy' &&
                                        decision?.item.id !== item.id && (
                                            <div className="flex flex-wrap gap-2">
                                                {item.can_mark_paid && (
                                                    <Button
                                                        type="button"
                                                        onClick={() =>
                                                            setDecision({
                                                                item,
                                                                markPaid: true,
                                                            })
                                                        }
                                                    >
                                                        Tandai paid
                                                    </Button>
                                                )}
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setDecision({
                                                            item,
                                                            markPaid: false,
                                                        })
                                                    }
                                                >
                                                    Tutup selisih
                                                </Button>
                                            </div>
                                        )}

                                    {decision?.item.id === item.id && (
                                        <form
                                            onSubmit={submit}
                                            className="space-y-2 border-t pt-3"
                                        >
                                            <label
                                                htmlFor={`reason-${item.id}`}
                                                className="text-sm font-medium"
                                            >
                                                {decision.markPaid
                                                    ? 'Alasan menandai paid (mis. mutasi bank cocok)'
                                                    : 'Alasan menutup selisih'}
                                            </label>
                                            <textarea
                                                id={`reason-${item.id}`}
                                                required
                                                maxLength={500}
                                                value={reason}
                                                onChange={(e) =>
                                                    setReason(e.target.value)
                                                }
                                                className="min-h-20 w-full rounded-md border bg-background p-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                            />
                                            <div className="flex flex-wrap gap-2">
                                                <Button
                                                    type="submit"
                                                    disabled={
                                                        submitting ||
                                                        reason.trim() === ''
                                                    }
                                                >
                                                    {submitting
                                                        ? 'Menyimpan…'
                                                        : 'Konfirmasi'}
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    disabled={submitting}
                                                    onClick={() => {
                                                        setDecision(null);
                                                        setReason('');
                                                    }}
                                                >
                                                    Batal
                                                </Button>
                                            </div>
                                        </form>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section
                    aria-labelledby="payments-title"
                    aria-busy={loading}
                    className="space-y-3"
                >
                    <div className="flex flex-wrap items-end justify-between gap-2">
                        <h2
                            id="payments-title"
                            className="text-lg font-semibold"
                        >
                            Payment ({payments.total})
                        </h2>
                        <label className="flex items-center gap-2 text-sm">
                            Status
                            <select
                                value={filters.status}
                                onChange={(e) => filter(e.target.value)}
                                className="min-h-10 rounded-md border bg-background px-2"
                            >
                                <option value="">Semua</option>
                                {statuses.map((status) => (
                                    <option key={status} value={status}>
                                        {status}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>

                    {payments.data.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                            Belum ada payment untuk filter ini.
                        </p>
                    ) : (
                        <ul
                            className={`divide-y rounded-xl border bg-background ${loading ? 'opacity-60' : ''}`}
                        >
                            {payments.data.map((payment) => (
                                <li
                                    key={payment.id}
                                    className="flex flex-wrap items-center justify-between gap-2 p-3 text-sm"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {payment.order_number}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {payment.provider} ·{' '}
                                            {payment.provider_ref ?? '-'} ·{' '}
                                            {payment.created_at}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className="font-medium">
                                            {formatRupiah(payment.amount)}
                                        </span>
                                        <StatusBadge status={payment.status} />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}

                    <nav
                        aria-label="Halaman payment"
                        className="flex items-center justify-between text-sm"
                    >
                        {payments.prev_page_url ? (
                            <Link href={payments.prev_page_url} preserveScroll>
                                ← Sebelumnya
                            </Link>
                        ) : (
                            <span />
                        )}
                        <span className="text-muted-foreground">
                            {payments.current_page} / {payments.last_page}
                        </span>
                        {payments.next_page_url ? (
                            <Link href={payments.next_page_url} preserveScroll>
                                Berikutnya →
                            </Link>
                        ) : (
                            <span />
                        )}
                    </nav>
                </section>

                <section aria-labelledby="events-title" className="space-y-3">
                    <h2 id="events-title" className="text-lg font-semibold">
                        Webhook terbaru
                    </h2>
                    {events.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                            Belum ada webhook payment.
                        </p>
                    ) : (
                        <ul className="divide-y rounded-xl border bg-background">
                            {events.map((event) => (
                                <li
                                    key={event.id}
                                    className="flex flex-wrap items-center justify-between gap-2 p-3 text-sm"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {event.event_type} ·{' '}
                                            {event.provider_ref ?? '-'}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {event.provider_event_id} ·{' '}
                                            {event.occurred_at ?? '-'}
                                            {event.error_message
                                                ? ` · ${event.error_message}`
                                                : ''}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span>{money(event.amount)}</span>
                                        <StatusBadge status={event.status} />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
