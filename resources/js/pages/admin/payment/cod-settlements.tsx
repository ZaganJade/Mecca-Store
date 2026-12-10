import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type {
    CodSettlementItem,
    CodSettlementPageProps,
    CodSettlementStatus,
} from '@/types/payment';

type ActiveModal =
    | { type: 'collect'; item: CodSettlementItem }
    | { type: 'fail'; item: CodSettlementItem }
    | { type: 'settle'; item: CodSettlementItem }
    | { type: 'reconcile'; item: CodSettlementItem }
    | null;

const STATUS_LABELS: Record<CodSettlementStatus, string> = {
    awaiting_collection: 'Menunggu Penagihan',
    collected: 'Tertagih Kurir',
    settled: 'Settled (Paid)',
    discrepancy: 'Discrepancy',
    failed: 'Gagal / RTS',
};

const STATUS_BADGES: Record<CodSettlementStatus, string> = {
    awaiting_collection: 'bg-amber-100 text-amber-800',
    collected: 'bg-sky-100 text-sky-800',
    settled: 'bg-emerald-100 text-emerald-800',
    discrepancy: 'bg-red-100 text-red-800',
    failed: 'bg-accent text-foreground/80',
};

function formatRupiah(amount: number | null): string {
    if (amount === null) {
        return '-';
    }

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
}

export default function CodSettlementsPage({
    settlements,
    pagination,
    canReconcile,
    filters,
    settlementTolerance,
    summary,
}: CodSettlementPageProps) {
    const { props } = usePage<{
        flash?: { success?: string; status?: string; error?: string };
        errors?: Record<string, string>;
    }>();

    const [activeModal, setActiveModal] = useState<ActiveModal>(null);
    const [submitting, setSubmitting] = useState(false);
    const [amountInput, setAmountInput] = useState('');
    const [remittedInput, setRemittedInput] = useState(false);
    const [referenceInput, setReferenceInput] = useState('');
    const [notesInput, setNotesInput] = useState('');

    const openModal = (modal: ActiveModal) => {
        setActiveModal(modal);
        setReferenceInput('');
        setNotesInput('');
        setRemittedInput(false);
        setAmountInput('');
    };

    const handleFilter = (status: string) => {
        router.get(
            '/admin/payments/cod-settlements',
            status ? { status } : {},
            { preserveState: true, replace: true },
        );
    };

    const handleSubmitModal = (e: React.FormEvent) => {
        e.preventDefault();
        if (!activeModal) {
            return;
        }

        const { type, item } = activeModal;
        const baseUrl = `/admin/payments/cod-settlements/${item.id}`;
        setSubmitting(true);

        const options = {
            preserveScroll: true,
            onSuccess: () => setActiveModal(null),
            onFinish: () => setSubmitting(false),
        };

        if (type === 'collect') {
            router.post(
                `${baseUrl}/collect`,
                { collected_amount: Number(amountInput) },
                options,
            );
            return;
        }

        if (type === 'fail') {
            router.post(`${baseUrl}/fail`, { reason: notesInput }, options);
            return;
        }

        if (type === 'settle') {
            router.post(
                `${baseUrl}/settle`,
                {
                    received_amount: remittedInput ? Number(amountInput) : 0,
                    remitted: remittedInput,
                    settlement_reference: referenceInput || null,
                    reason: notesInput || null,
                },
                options,
            );
            return;
        }

        router.post(
            `${baseUrl}/reconcile`,
            {
                reconciled_amount: Number(amountInput),
                remitted: remittedInput,
                reconciliation_notes: notesInput,
                settlement_reference: referenceInput || null,
            },
            options,
        );
    };

    const flashSuccess = props.flash?.success ?? props.flash?.status;
    const errorMessage =
        props.flash?.error ??
        props.errors?.status ??
        Object.values(props.errors ?? {})[0];

    return (
        <>
            <Head title="Settlement & Discrepancy COD" />

            <div className="flex flex-1 flex-col gap-4 p-4">
                <header className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-medium text-foreground md:text-3xl">
                            Settlement & Discrepancy COD
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            COD baru dianggap paid setelah dana diterima toko
                            dan cocok. Toleransi aktif:{' '}
                            <span className="font-semibold text-primary">
                                {formatRupiah(settlementTolerance)}
                            </span>
                        </p>
                    </div>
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
                            Menunggu Penagihan
                        </p>
                        <p className="mt-1 text-2xl font-bold text-foreground">
                            {summary.awaiting_collection}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Tertagih Kurir
                        </p>
                        <p className="mt-1 text-2xl font-bold text-sky-700">
                            {summary.collected}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Discrepancy
                        </p>
                        <p className="mt-1 text-2xl font-bold text-red-700">
                            {summary.discrepancy}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Settled (Paid)
                        </p>
                        <p className="mt-1 text-2xl font-bold text-emerald-700">
                            {summary.settled}
                        </p>
                    </div>
                </section>

                <nav
                    aria-label="Filter status COD"
                    className="flex flex-wrap gap-2"
                >
                    {[
                        { key: '', label: 'Semua' },
                        {
                            key: 'awaiting_collection',
                            label: 'Awaiting Collection',
                        },
                        { key: 'collected', label: 'Collected' },
                        { key: 'discrepancy', label: 'Discrepancy' },
                        { key: 'settled', label: 'Settled' },
                        { key: 'failed', label: 'Failed / RTS' },
                    ].map((tab) => {
                        const active = filters.status === tab.key;

                        return (
                            <button
                                key={tab.key || 'all'}
                                type="button"
                                onClick={() => handleFilter(tab.key)}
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

                {settlements.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-input bg-card p-8 text-center text-sm text-muted-foreground">
                        Belum ada data settlement COD untuk filter ini.
                    </div>
                ) : (
                    <>
                        {/* Tampilan kartu mobile (<768px) */}
                        <div className="space-y-3 lg:hidden">
                            {settlements.map((item) => (
                                <article
                                    key={item.id}
                                    className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="min-w-0">
                                            <p className="font-semibold text-foreground">
                                                {item.order_number}
                                            </p>
                                            <p className="font-mono text-xs text-muted-foreground">
                                                {item.provider_ref ?? '-'}
                                            </p>
                                        </div>
                                        <span
                                            className={`shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold ${STATUS_BADGES[item.status]}`}
                                        >
                                            {STATUS_LABELS[item.status]}
                                        </span>
                                    </div>

                                    <dl className="grid grid-cols-2 gap-2 text-xs">
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Tagihan
                                            </dt>
                                            <dd className="font-semibold text-foreground">
                                                {formatRupiah(
                                                    item.expected_amount,
                                                )}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Diterima Toko
                                            </dt>
                                            <dd className="font-semibold text-foreground">
                                                {formatRupiah(
                                                    item.settled_amount,
                                                )}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Status Payment
                                            </dt>
                                            <dd className="uppercase">
                                                {item.payment_status}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Selisih
                                            </dt>
                                            <dd className="font-semibold">
                                                {formatRupiah(
                                                    item.discrepancy_amount,
                                                )}
                                            </dd>
                                        </div>
                                    </dl>

                                    {item.discrepancy_reason && (
                                        <p className="rounded bg-red-50 p-2 text-xs text-red-700">
                                            {item.discrepancy_reason}
                                        </p>
                                    )}

                                    <div className="flex flex-wrap gap-2 pt-1">
                                        {item.status ===
                                            'awaiting_collection' && (
                                            <>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        openModal({
                                                            type: 'collect',
                                                            item,
                                                        })
                                                    }
                                                    className="flex-1 rounded-lg bg-primary px-3 py-2 text-xs font-medium text-white"
                                                >
                                                    Tandai Collected
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        openModal({
                                                            type: 'fail',
                                                            item,
                                                        })
                                                    }
                                                    className="rounded-lg border border-red-300 px-3 py-2 text-xs font-medium text-red-700"
                                                >
                                                    Gagal / RTS
                                                </button>
                                            </>
                                        )}

                                        {item.status === 'collected' && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    openModal({
                                                        type: 'settle',
                                                        item,
                                                    })
                                                }
                                                className="w-full rounded-lg bg-primary px-3 py-2 text-xs font-medium text-white"
                                            >
                                                Catat Setoran COD
                                            </button>
                                        )}

                                        {canReconcile &&
                                            item.status === 'discrepancy' && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        openModal({
                                                            type: 'reconcile',
                                                            item,
                                                        })
                                                    }
                                                    className="w-full rounded-lg bg-primary px-3 py-2 text-xs font-medium text-white"
                                                >
                                                    Rekonsiliasi & Settle
                                                </button>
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
                                            Order / Ref
                                        </th>
                                        <th className="px-4 py-3">
                                            Status COD
                                        </th>
                                        <th className="px-4 py-3">
                                            Status Payment
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Tagihan
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Setoran
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Selisih
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-neutral-200">
                                    {settlements.map((item) => (
                                        <tr
                                            key={item.id}
                                            className="hover:bg-muted"
                                        >
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-foreground">
                                                    {item.order_number}
                                                </div>
                                                <div className="font-mono text-xs text-muted-foreground">
                                                    {item.provider_ref ?? '-'}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${STATUS_BADGES[item.status]}`}
                                                >
                                                    {STATUS_LABELS[item.status]}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-xs text-foreground/80 uppercase">
                                                {item.payment_status}
                                            </td>
                                            <td className="px-4 py-3 text-right font-medium">
                                                {formatRupiah(
                                                    item.expected_amount,
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {formatRupiah(
                                                    item.settled_amount,
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {formatRupiah(
                                                    item.discrepancy_amount,
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <div className="inline-flex gap-2">
                                                    {item.status ===
                                                        'awaiting_collection' && (
                                                        <>
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    openModal({
                                                                        type: 'collect',
                                                                        item,
                                                                    })
                                                                }
                                                                className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                                                            >
                                                                Collected
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    openModal({
                                                                        type: 'fail',
                                                                        item,
                                                                    })
                                                                }
                                                                className="rounded-lg border border-red-300 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50"
                                                            >
                                                                RTS / Gagal
                                                            </button>
                                                        </>
                                                    )}
                                                    {item.status ===
                                                        'collected' && (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                openModal({
                                                                    type: 'settle',
                                                                    item,
                                                                })
                                                            }
                                                            className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                                                        >
                                                            Catat Setoran
                                                        </button>
                                                    )}
                                                    {canReconcile &&
                                                        item.status ===
                                                            'discrepancy' && (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    openModal({
                                                                        type: 'reconcile',
                                                                        item,
                                                                    })
                                                                }
                                                                className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                                                            >
                                                                Rekonsiliasi
                                                            </button>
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
                        aria-label="Halaman settlement"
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
                        onSubmit={handleSubmitModal}
                        className="max-h-full w-full max-w-md animate-rise space-y-4 overflow-y-auto rounded-3xl border bg-card p-6 shadow-lift"
                    >
                        <h2 className="text-base font-semibold text-foreground">
                            {activeModal.type === 'collect' &&
                                'Tandai COD Tertagih (Delivered)'}
                            {activeModal.type === 'fail' &&
                                'Tandai COD Gagal / RTS'}
                            {activeModal.type === 'settle' &&
                                'Catat Setoran COD'}
                            {activeModal.type === 'reconcile' &&
                                'Rekonsiliasi Discrepancy COD'}
                        </h2>

                        <p className="text-xs text-muted-foreground">
                            Pesanan{' '}
                            <span className="font-semibold">
                                {activeModal.item.order_number}
                            </span>{' '}
                            — Tagihan{' '}
                            {formatRupiah(activeModal.item.expected_amount)}
                        </p>

                        {(activeModal.type === 'settle' ||
                            activeModal.type === 'reconcile') && (
                            <label className="flex items-center gap-2 text-sm text-foreground/80">
                                <input
                                    type="checkbox"
                                    required={activeModal.type === 'reconcile'}
                                    checked={remittedInput}
                                    onChange={(e) =>
                                        setRemittedInput(e.target.checked)
                                    }
                                />
                                Dana sudah disetor kurir ke toko
                            </label>
                        )}

                        {activeModal.type !== 'fail' &&
                            (activeModal.type !== 'settle' ||
                                remittedInput) && (
                                <div>
                                    <label
                                        htmlFor="cod-amount"
                                        className="block text-xs font-medium text-foreground/80"
                                    >
                                        Nominal (Rp)
                                    </label>
                                    <input
                                        id="cod-amount"
                                        type="number"
                                        min={
                                            activeModal.type === 'reconcile'
                                                ? 1
                                                : 0
                                        }
                                        required
                                        value={amountInput}
                                        onChange={(e) =>
                                            setAmountInput(e.target.value)
                                        }
                                        className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                    />
                                </div>
                            )}

                        {(activeModal.type === 'settle' ||
                            activeModal.type === 'reconcile') && (
                            <div>
                                <label
                                    htmlFor="cod-ref"
                                    className="block text-xs font-medium text-foreground/80"
                                >
                                    Referensi Setoran (Opsional)
                                </label>
                                <input
                                    id="cod-ref"
                                    type="text"
                                    value={referenceInput}
                                    onChange={(e) =>
                                        setReferenceInput(e.target.value)
                                    }
                                    className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                />
                            </div>
                        )}

                        {activeModal.type !== 'collect' && (
                            <div>
                                <label
                                    htmlFor="cod-notes"
                                    className="block text-xs font-medium text-foreground/80"
                                >
                                    {activeModal.type === 'fail' &&
                                        'Alasan Gagal / RTS (Wajib)'}
                                    {activeModal.type === 'settle' &&
                                        'Catatan (Opsional)'}
                                    {activeModal.type === 'reconcile' &&
                                        'Catatan Rekonsiliasi (Wajib)'}
                                </label>
                                <textarea
                                    id="cod-notes"
                                    rows={3}
                                    required={
                                        activeModal.type === 'fail' ||
                                        activeModal.type === 'reconcile'
                                    }
                                    value={notesInput}
                                    onChange={(e) =>
                                        setNotesInput(e.target.value)
                                    }
                                    className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                />
                            </div>
                        )}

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
                                disabled={submitting}
                                className="rounded-lg bg-primary px-4 py-2 text-xs font-medium text-white hover:bg-primary/90 disabled:opacity-50"
                            >
                                {submitting ? 'Menyimpan...' : 'Simpan'}
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </>
    );
}

CodSettlementsPage.layout = {
    breadcrumbs: [
        {
            title: 'Settlement COD',
            href: '/admin/payments/cod-settlements',
        },
    ],
};
