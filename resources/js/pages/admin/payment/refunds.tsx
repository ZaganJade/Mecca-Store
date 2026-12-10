import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type {
    EligibleRefundPaymentItem,
    RefundApprovalItem,
    RefundItem,
    RefundsPageProps,
    RefundStatus,
} from '@/types/payment';

type ActiveModal =
    | { type: 'create' }
    | {
          type: 'decide_approval';
          item: RefundApprovalItem;
          decision: 'approve' | 'reject';
      }
    | { type: 'retry'; item: RefundItem }
    | { type: 'complete_manual'; item: RefundItem }
    | { type: 'fail_manual'; item: RefundItem }
    | null;

const STATUS_BADGES: Record<RefundStatus, string> = {
    processing: 'bg-amber-100 text-amber-800',
    succeeded: 'bg-emerald-100 text-emerald-800',
    failed: 'bg-red-100 text-red-800',
};

function formatRupiah(amount: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
}

export default function RefundsPage({
    refunds,
    pendingApprovals,
    eligiblePayments,
    pagination,
    filters,
    approvalThreshold,
    canApprove,
    summary,
}: RefundsPageProps) {
    const { props } = usePage<{
        flash?: { success?: string; status?: string; error?: string };
        errors?: Record<string, string>;
    }>();

    const [activeModal, setActiveModal] = useState<ActiveModal>(null);
    const [submitting, setSubmitting] = useState(false);

    // Form state
    const [paymentIdInput, setPaymentIdInput] = useState('');
    const [amountInput, setAmountInput] = useState('');
    const [idempotencyKeyInput, setIdempotencyKeyInput] = useState('');
    const [returnNumberInput, setReturnNumberInput] = useState('');
    const [reasonInput, setReasonInput] = useState('');
    const [confirmedInput, setConfirmedInput] = useState(false);
    const [manualRefInput, setManualRefInput] = useState('');
    const [bankNameInput, setBankNameInput] = useState('');
    const [accountNumberInput, setAccountNumberInput] = useState('');
    const [accountHolderInput, setAccountHolderInput] = useState('');

    const selectedPayment: EligibleRefundPaymentItem | undefined =
        eligiblePayments.find((p) => String(p.id) === paymentIdInput);

    const openModal = (modal: ActiveModal) => {
        setActiveModal(modal);
        setSubmitting(false);
        setConfirmedInput(false);
        setReasonInput('');
        setManualRefInput('');
        setBankNameInput('');
        setAccountNumberInput('');
        setAccountHolderInput('');
        setReturnNumberInput('');
        setIdempotencyKeyInput('');

        if (modal?.type === 'create') {
            const first = eligiblePayments[0];
            setPaymentIdInput(first ? String(first.id) : '');
            setAmountInput(
                first ? String(first.remaining_eligible_amount) : '',
            );
        }
    };

    const handleFilter = (nextStatus: string, nextChannel: string) => {
        const params: Record<string, string> = {};
        if (nextStatus) {
            params.status = nextStatus;
        }
        if (nextChannel) {
            params.channel = nextChannel;
        }

        router.get('/admin/payments/refunds', params, {
            preserveState: true,
            replace: true,
        });
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!activeModal) {
            return;
        }

        setSubmitting(true);
        const options = {
            preserveScroll: true,
            onSuccess: () => setActiveModal(null),
            onFinish: () => setSubmitting(false),
        };

        if (activeModal.type === 'create') {
            const key = returnNumberInput.trim() || idempotencyKeyInput.trim();
            router.post(
                '/admin/payments/refunds',
                {
                    payment_id: Number(paymentIdInput),
                    amount: Number(amountInput),
                    idempotency_key: key,
                    return_number: returnNumberInput.trim() || null,
                    reason: reasonInput,
                    confirmed: confirmedInput,
                    manual_transfer_reference: manualRefInput.trim() || null,
                    bank_name: bankNameInput.trim() || null,
                    account_number: accountNumberInput.trim() || null,
                    account_holder: accountHolderInput.trim() || null,
                },
                options,
            );
            return;
        }

        if (activeModal.type === 'decide_approval') {
            router.post(
                `/admin/payments/refunds/approvals/${activeModal.item.id}/decide`,
                {
                    decision: activeModal.decision,
                    notes: reasonInput,
                    confirmed: confirmedInput,
                    manual_transfer_reference: manualRefInput.trim() || null,
                },
                options,
            );
            return;
        }

        if (activeModal.type === 'retry') {
            router.post(
                `/admin/payments/refunds/${activeModal.item.id}/retry`,
                {
                    reason: reasonInput,
                    confirmed: confirmedInput,
                },
                options,
            );
            return;
        }

        if (activeModal.type === 'complete_manual') {
            router.post(
                `/admin/payments/refunds/${activeModal.item.id}/complete-manual`,
                {
                    manual_transfer_reference: manualRefInput,
                    notes: reasonInput || null,
                    confirmed: confirmedInput,
                },
                options,
            );
            return;
        }

        router.post(
            `/admin/payments/refunds/${activeModal.item.id}/fail-manual`,
            {
                reason: reasonInput,
                confirmed: confirmedInput,
            },
            options,
        );
    };

    const flashSuccess = props.flash?.success ?? props.flash?.status;
    const errorMessage =
        props.flash?.error ??
        props.errors?.amount ??
        props.errors?.status ??
        Object.values(props.errors ?? {})[0];

    const parsedAmount = Number(amountInput || 0);
    const needsApproval = parsedAmount > approvalThreshold && !canApprove;

    return (
        <>
            <Head title="Refund Terkendali" />

            <div className="flex flex-1 flex-col gap-4 p-4">
                <header className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-medium text-foreground md:text-3xl">
                            Refund Terkendali
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Total refund processing + succeeded dibatasi nominal
                            eligible terbayar. Ambang approval Owner:{' '}
                            <span className="font-semibold text-primary">
                                {formatRupiah(approvalThreshold)}
                            </span>
                        </p>
                    </div>

                    <button
                        type="button"
                        disabled={eligiblePayments.length === 0}
                        onClick={() => openModal({ type: 'create' })}
                        className="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-medium text-white hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Ajukan Refund Baru
                    </button>
                </header>

                {flashSuccess && (
                    <div
                        role="status"
                        className="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800"
                    >
                        {flashSuccess}
                    </div>
                )}

                {errorMessage && (
                    <div
                        role="alert"
                        className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"
                    >
                        {errorMessage}
                    </div>
                )}

                <section className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Menunggu Approval Owner
                        </p>
                        <p className="mt-1 text-2xl font-bold text-primary">
                            {summary.pending_approvals}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Processing
                        </p>
                        <p className="mt-1 text-2xl font-bold text-amber-700">
                            {summary.processing}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Berhasil (Succeeded)
                        </p>
                        <p className="mt-1 text-2xl font-bold text-emerald-700">
                            {summary.succeeded}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Gagal / Rekonsiliasi
                        </p>
                        <p className="mt-1 text-2xl font-bold text-red-700">
                            {summary.failed}
                        </p>
                    </div>
                </section>

                {pendingApprovals.length > 0 && (
                    <section
                        aria-label="Antrean Approval Owner"
                        className="space-y-3 rounded-xl border border-amber-200 bg-amber-50/60 p-4"
                    >
                        <div>
                            <h2 className="text-sm font-semibold text-foreground">
                                Antrean Persetujuan Owner (Di atas{' '}
                                {formatRupiah(approvalThreshold)})
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                Hanya Owner yang dapat menyetujui atau menolak
                                pengajuan refund di atas ambang kebijakan.
                            </p>
                        </div>

                        <div className="grid gap-3 md:grid-cols-2">
                            {pendingApprovals.map((approval) => (
                                <article
                                    key={approval.id}
                                    className="space-y-2 rounded-lg border border-amber-200 bg-card p-3"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <p className="text-sm font-semibold text-foreground">
                                                {approval.order_number}
                                            </p>
                                            <p className="font-mono text-xs text-muted-foreground">
                                                Key: {approval.idempotency_key}
                                            </p>
                                        </div>
                                        <span className="text-sm font-bold text-primary">
                                            {formatRupiah(approval.amount)}
                                        </span>
                                    </div>

                                    <p className="text-xs text-foreground/80">
                                        {approval.reason}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        Channel: {approval.channel_label} •
                                        Diajukan oleh:{' '}
                                        {approval.requested_by_name ?? 'Admin'}
                                    </p>

                                    {canApprove && (
                                        <div className="flex gap-2 pt-1">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    openModal({
                                                        type: 'decide_approval',
                                                        item: approval,
                                                        decision: 'approve',
                                                    })
                                                }
                                                className="flex-1 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                                            >
                                                Setujui & Proses
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    openModal({
                                                        type: 'decide_approval',
                                                        item: approval,
                                                        decision: 'reject',
                                                    })
                                                }
                                                className="rounded-lg border border-red-300 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50"
                                            >
                                                Tolak
                                            </button>
                                        </div>
                                    )}
                                </article>
                            ))}
                        </div>
                    </section>
                )}

                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <nav
                        aria-label="Filter status refund"
                        className="flex flex-wrap gap-2"
                    >
                        {[
                            { key: '', label: 'Semua Status' },
                            { key: 'processing', label: 'Processing' },
                            { key: 'succeeded', label: 'Succeeded' },
                            { key: 'failed', label: 'Failed' },
                        ].map((tab) => {
                            const active = filters.status === tab.key;
                            return (
                                <button
                                    key={tab.key || 'all-status'}
                                    type="button"
                                    onClick={() =>
                                        handleFilter(tab.key, filters.channel)
                                    }
                                    className={`rounded-lg px-3 py-1.5 text-xs font-medium transition ${
                                        active
                                            ? 'bg-primary text-white'
                                            : 'border border-border bg-card text-foreground/80 hover:bg-muted'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            );
                        })}
                    </nav>

                    <div className="flex flex-wrap gap-2">
                        {[
                            { key: '', label: 'Semua Channel' },
                            { key: 'gateway', label: 'Gateway' },
                            { key: 'manual_transfer', label: 'Manual (COD)' },
                        ].map((ch) => {
                            const active = filters.channel === ch.key;
                            return (
                                <button
                                    key={ch.key || 'all-channel'}
                                    type="button"
                                    onClick={() =>
                                        handleFilter(filters.status, ch.key)
                                    }
                                    className={`rounded-lg px-3 py-1.5 text-xs font-medium transition ${
                                        active
                                            ? 'bg-neutral-900 text-white'
                                            : 'border border-border bg-card text-foreground/80 hover:bg-muted'
                                    }`}
                                >
                                    {ch.label}
                                </button>
                            );
                        })}
                    </div>
                </div>

                {refunds.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-input bg-card p-8 text-center text-sm text-muted-foreground">
                        Belum ada data refund untuk filter ini.
                    </div>
                ) : (
                    <>
                        {/* Tampilan kartu mobile (<768px) */}
                        <div className="space-y-3 lg:hidden">
                            {refunds.map((item) => (
                                <article
                                    key={item.id}
                                    className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="min-w-0">
                                            <p className="font-semibold text-foreground">
                                                {item.refund_number}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {item.order_number}
                                                {item.return_number
                                                    ? ` • ${item.return_number}`
                                                    : ''}
                                            </p>
                                        </div>
                                        <span
                                            className={`shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold ${STATUS_BADGES[item.status]}`}
                                        >
                                            {item.status_label}
                                        </span>
                                    </div>

                                    <dl className="grid grid-cols-2 gap-2 text-xs">
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Nominal
                                            </dt>
                                            <dd className="font-semibold text-foreground">
                                                {formatRupiah(item.amount)}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Channel
                                            </dt>
                                            <dd>{item.channel_label}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Idempotency Key
                                            </dt>
                                            <dd className="font-mono break-all">
                                                {item.idempotency_key}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Percobaan
                                            </dt>
                                            <dd>#{item.attempt_count}</dd>
                                        </div>
                                    </dl>

                                    <p className="text-xs text-foreground/80">
                                        {item.reason}
                                    </p>

                                    {item.failure_reason && (
                                        <p className="rounded bg-red-50 p-2 text-xs text-red-700">
                                            {item.failure_reason}
                                        </p>
                                    )}

                                    <div className="flex flex-wrap gap-2 pt-1">
                                        {item.status === 'failed' && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    openModal({
                                                        type: 'retry',
                                                        item,
                                                    })
                                                }
                                                className="w-full rounded-lg bg-primary px-3 py-2 text-xs font-medium text-white"
                                            >
                                                Retry Idempotent
                                            </button>
                                        )}

                                        {item.status === 'processing' &&
                                            item.channel ===
                                                'manual_transfer' && (
                                                <>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            openModal({
                                                                type: 'complete_manual',
                                                                item,
                                                            })
                                                        }
                                                        className="flex-1 rounded-lg bg-primary px-3 py-2 text-xs font-medium text-white"
                                                    >
                                                        Konfirmasi Transfer
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            openModal({
                                                                type: 'fail_manual',
                                                                item,
                                                            })
                                                        }
                                                        className="rounded-lg border border-red-300 px-3 py-2 text-xs font-medium text-red-700"
                                                    >
                                                        Tandai Gagal
                                                    </button>
                                                </>
                                            )}
                                    </div>
                                </article>
                            ))}
                        </div>

                        {/* Tampilan tabel desktop (>=768px) */}
                        <div className="hidden overflow-x-auto rounded-xl border border-border bg-card lg:block">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-border bg-muted text-xs text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-4 py-3">
                                            Refund / Order
                                        </th>
                                        <th className="px-4 py-3">
                                            Channel & Key
                                        </th>
                                        <th className="px-4 py-3">Status</th>
                                        <th className="px-4 py-3 text-right">
                                            Nominal
                                        </th>
                                        <th className="px-4 py-3">
                                            Referensi / Catatan
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-neutral-200">
                                    {refunds.map((item) => (
                                        <tr
                                            key={item.id}
                                            className="hover:bg-muted"
                                        >
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-foreground">
                                                    {item.refund_number}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {item.order_number}
                                                    {item.return_number
                                                        ? ` • ${item.return_number}`
                                                        : ''}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="text-xs font-medium text-foreground">
                                                    {item.channel_label}
                                                </div>
                                                <div className="font-mono text-xs text-muted-foreground">
                                                    {item.idempotency_key}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${STATUS_BADGES[item.status]}`}
                                                >
                                                    {item.status_label}
                                                </span>
                                                <div className="mt-1 text-xs text-muted-foreground">
                                                    Percobaan #
                                                    {item.attempt_count}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-right font-semibold">
                                                {formatRupiah(item.amount)}
                                            </td>
                                            <td className="max-w-xs px-4 py-3 text-xs text-foreground/80">
                                                <div className="font-mono text-muted-foreground">
                                                    {item.provider_refund_ref ??
                                                        item.manual_transfer_reference ??
                                                        '-'}
                                                </div>
                                                <p className="truncate">
                                                    {item.reason}
                                                </p>
                                                {item.failure_reason && (
                                                    <p className="text-red-700">
                                                        {item.failure_reason}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <div className="inline-flex gap-2">
                                                    {item.status ===
                                                        'failed' && (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                openModal({
                                                                    type: 'retry',
                                                                    item,
                                                                })
                                                            }
                                                            className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                                                        >
                                                            Retry
                                                        </button>
                                                    )}
                                                    {item.status ===
                                                        'processing' &&
                                                        item.channel ===
                                                            'manual_transfer' && (
                                                            <>
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        openModal(
                                                                            {
                                                                                type: 'complete_manual',
                                                                                item,
                                                                            },
                                                                        )
                                                                    }
                                                                    className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                                                                >
                                                                    Selesai
                                                                    Transfer
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        openModal(
                                                                            {
                                                                                type: 'fail_manual',
                                                                                item,
                                                                            },
                                                                        )
                                                                    }
                                                                    className="rounded-lg border border-red-300 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50"
                                                                >
                                                                    Gagal
                                                                </button>
                                                            </>
                                                        )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </>
                )}

                {pagination.last_page > 1 && (
                    <nav
                        aria-label="Halaman refund"
                        className="flex flex-wrap items-center justify-center gap-4 text-sm"
                    >
                        {pagination.previous_url && (
                            <Link
                                href={pagination.previous_url}
                                className="underline"
                            >
                                Sebelumnya
                            </Link>
                        )}
                        <span>
                            Halaman {pagination.page} dari{' '}
                            {pagination.last_page}
                        </span>
                        {pagination.next_url && (
                            <Link
                                href={pagination.next_url}
                                className="underline"
                            >
                                Berikutnya
                            </Link>
                        )}
                    </nav>
                )}
            </div>

            {activeModal && (
                <div
                    role="dialog"
                    aria-modal="true"
                    className="fixed inset-0 z-50 flex animate-fade items-center justify-center bg-black/40 p-4 backdrop-blur-[3px]"
                >
                    <form
                        onSubmit={handleSubmit}
                        className="max-h-full w-full max-w-md animate-rise space-y-4 overflow-y-auto rounded-3xl border bg-card p-6 shadow-lift"
                    >
                        <h2 className="text-base font-semibold text-foreground">
                            {activeModal.type === 'create' &&
                                'Ajukan Refund Baru'}
                            {activeModal.type === 'decide_approval' &&
                                (activeModal.decision === 'approve'
                                    ? 'Setujui & Proses Refund'
                                    : 'Tolak Pengajuan Refund')}
                            {activeModal.type === 'retry' &&
                                'Retry Refund Idempotent'}
                            {activeModal.type === 'complete_manual' &&
                                'Konfirmasi Transfer Manual (COD)'}
                            {activeModal.type === 'fail_manual' &&
                                'Tandai Transfer Manual Gagal'}
                        </h2>

                        {activeModal.type === 'create' && (
                            <>
                                <div>
                                    <label
                                        htmlFor="refund-payment"
                                        className="block text-xs font-medium text-foreground/80"
                                    >
                                        Pembayaran Eligible
                                    </label>
                                    <select
                                        id="refund-payment"
                                        required
                                        value={paymentIdInput}
                                        onChange={(e) => {
                                            setPaymentIdInput(e.target.value);
                                            const found = eligiblePayments.find(
                                                (p) =>
                                                    String(p.id) ===
                                                    e.target.value,
                                            );
                                            if (found) {
                                                setAmountInput(
                                                    String(
                                                        found.remaining_eligible_amount,
                                                    ),
                                                );
                                            }
                                        }}
                                        className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                    >
                                        {eligiblePayments.map((payment) => (
                                            <option
                                                key={payment.id}
                                                value={payment.id}
                                            >
                                                {payment.order_number} (
                                                {payment.method.toUpperCase()})
                                                — Sisa{' '}
                                                {formatRupiah(
                                                    payment.remaining_eligible_amount,
                                                )}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label
                                        htmlFor="refund-amount"
                                        className="block text-xs font-medium text-foreground/80"
                                    >
                                        Nominal Refund (Rp)
                                    </label>
                                    <input
                                        id="refund-amount"
                                        type="number"
                                        min={1}
                                        max={
                                            selectedPayment?.remaining_eligible_amount
                                        }
                                        required
                                        value={amountInput}
                                        onChange={(e) =>
                                            setAmountInput(e.target.value)
                                        }
                                        className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                    />
                                    {needsApproval && (
                                        <p className="mt-1 text-xs text-amber-700">
                                            Melebihi ambang{' '}
                                            {formatRupiah(approvalThreshold)} —
                                            akan diajukan ke antrean persetujuan
                                            Owner.
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label
                                        htmlFor="refund-return-number"
                                        className="block text-xs font-medium text-foreground/80"
                                    >
                                        Nomor Retur (Dipakai sebagai Idempotency
                                        Key)
                                    </label>
                                    <input
                                        id="refund-return-number"
                                        type="text"
                                        placeholder="Mis. RET-20261209-XXXX"
                                        value={returnNumberInput}
                                        onChange={(e) =>
                                            setReturnNumberInput(e.target.value)
                                        }
                                        className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                    />
                                </div>

                                {!returnNumberInput.trim() && (
                                    <div>
                                        <label
                                            htmlFor="refund-idempotency-key"
                                            className="block text-xs font-medium text-foreground/80"
                                        >
                                            Idempotency Key Unik (Wajib jika
                                            tanpa nomor retur)
                                        </label>
                                        <input
                                            id="refund-idempotency-key"
                                            type="text"
                                            required={!returnNumberInput.trim()}
                                            value={idempotencyKeyInput}
                                            onChange={(e) =>
                                                setIdempotencyKeyInput(
                                                    e.target.value,
                                                )
                                            }
                                            className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                        />
                                    </div>
                                )}

                                {selectedPayment?.is_cod && (
                                    <div className="space-y-2 rounded-lg border border-border bg-muted p-3">
                                        <p className="text-xs font-semibold text-foreground">
                                            Detail Rekening Transfer Manual
                                            (COD)
                                        </p>
                                        <input
                                            type="text"
                                            placeholder="Nama Bank (mis. BCA)"
                                            value={bankNameInput}
                                            onChange={(e) =>
                                                setBankNameInput(e.target.value)
                                            }
                                            className="w-full rounded-lg border border-input bg-card px-3 py-1.5 text-xs"
                                        />
                                        <input
                                            type="text"
                                            placeholder="Nomor Rekening"
                                            value={accountNumberInput}
                                            onChange={(e) =>
                                                setAccountNumberInput(
                                                    e.target.value,
                                                )
                                            }
                                            className="w-full rounded-lg border border-input bg-card px-3 py-1.5 text-xs"
                                        />
                                        <input
                                            type="text"
                                            placeholder="Nama Pemilik Rekening"
                                            value={accountHolderInput}
                                            onChange={(e) =>
                                                setAccountHolderInput(
                                                    e.target.value,
                                                )
                                            }
                                            className="w-full rounded-lg border border-input bg-card px-3 py-1.5 text-xs"
                                        />
                                        <input
                                            type="text"
                                            placeholder="Referensi Bukti Transfer (Opsional jika sudah ditransfer)"
                                            value={manualRefInput}
                                            onChange={(e) =>
                                                setManualRefInput(
                                                    e.target.value,
                                                )
                                            }
                                            className="w-full rounded-lg border border-input bg-card px-3 py-1.5 text-xs"
                                        />
                                    </div>
                                )}
                            </>
                        )}

                        {activeModal.type === 'decide_approval' && (
                            <>
                                <p className="text-xs text-muted-foreground">
                                    Order{' '}
                                    <span className="font-semibold">
                                        {activeModal.item.order_number}
                                    </span>{' '}
                                    — {formatRupiah(activeModal.item.amount)} (
                                    {activeModal.item.channel_label})
                                </p>
                                {activeModal.decision === 'approve' &&
                                    activeModal.item.channel ===
                                        'manual_transfer' && (
                                        <div>
                                            <label
                                                htmlFor="approval-manual-ref"
                                                className="block text-xs font-medium text-foreground/80"
                                            >
                                                Referensi Transfer Manual
                                                (Opsional)
                                            </label>
                                            <input
                                                id="approval-manual-ref"
                                                type="text"
                                                value={manualRefInput}
                                                onChange={(e) =>
                                                    setManualRefInput(
                                                        e.target.value,
                                                    )
                                                }
                                                className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                            />
                                        </div>
                                    )}
                            </>
                        )}

                        {activeModal.type === 'complete_manual' && (
                            <div>
                                <label
                                    htmlFor="manual-transfer-ref"
                                    className="block text-xs font-medium text-foreground/80"
                                >
                                    Nomor Referensi Bukti Transfer (Wajib)
                                </label>
                                <input
                                    id="manual-transfer-ref"
                                    type="text"
                                    required
                                    value={manualRefInput}
                                    onChange={(e) =>
                                        setManualRefInput(e.target.value)
                                    }
                                    className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                />
                            </div>
                        )}

                        <div>
                            <label
                                htmlFor="refund-reason"
                                className="block text-xs font-medium text-foreground/80"
                            >
                                {activeModal.type === 'decide_approval'
                                    ? activeModal.decision === 'reject'
                                        ? 'Alasan Penolakan (Wajib)'
                                        : 'Catatan Persetujuan (Opsional)'
                                    : activeModal.type === 'complete_manual'
                                      ? 'Catatan Transfer (Opsional)'
                                      : 'Alasan (Wajib)'}
                            </label>
                            <textarea
                                id="refund-reason"
                                rows={3}
                                required={
                                    activeModal.type === 'create' ||
                                    activeModal.type === 'retry' ||
                                    activeModal.type === 'fail_manual' ||
                                    (activeModal.type === 'decide_approval' &&
                                        activeModal.decision === 'reject')
                                }
                                value={reasonInput}
                                onChange={(e) => setReasonInput(e.target.value)}
                                className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                            />
                        </div>

                        <label className="flex items-start gap-2 rounded-lg border border-border bg-muted p-3 text-xs text-foreground/80">
                            <input
                                type="checkbox"
                                required
                                checked={confirmedInput}
                                onChange={(e) =>
                                    setConfirmedInput(e.target.checked)
                                }
                                className="mt-0.5"
                            />
                            <span>
                                Saya mengonfirmasi aksi kritis refund ini dan
                                memahami bahwa keputusan tercatat permanen pada
                                activity log.
                            </span>
                        </label>

                        <div className="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                disabled={submitting}
                                onClick={() => openModal(null)}
                                className="rounded-xl border border-input bg-card px-4 py-2 text-xs font-medium text-foreground/80"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={submitting || !confirmedInput}
                                className="rounded-lg bg-primary px-4 py-2 text-xs font-medium text-white hover:bg-primary/90 disabled:opacity-50"
                            >
                                {submitting ? 'Memproses...' : 'Konfirmasi'}
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </>
    );
}

RefundsPage.layout = {
    breadcrumbs: [
        {
            title: 'Refund Terkendali',
            href: '/admin/payments/refunds',
        },
    ],
};
