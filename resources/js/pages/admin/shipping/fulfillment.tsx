import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type {
    FulfillmentOrderItem,
    FulfillmentPageProps,
} from '@/types/shipping';

type ModalAction =
    | { type: 'pack'; order: FulfillmentOrderItem }
    | { type: 'ship'; order: FulfillmentOrderItem }
    | { type: 'deliver'; order: FulfillmentOrderItem }
    | { type: 'fail-delivery'; order: FulfillmentOrderItem }
    | { type: 'return-to-sender'; order: FulfillmentOrderItem }
    | { type: 'receive-rts'; order: FulfillmentOrderItem }
    | { type: 'reship'; order: FulfillmentOrderItem }
    | null;

const STATUS_BADGES: Record<string, string> = {
    confirmed: 'bg-amber-100 text-amber-800',
    processing: 'bg-sky-100 text-sky-800',
    packed: 'bg-indigo-100 text-indigo-800',
    shipped: 'bg-purple-100 text-purple-800',
    delivered: 'bg-emerald-100 text-emerald-800',
    delivery_failed: 'bg-red-100 text-red-800',
    returning_to_sender: 'bg-orange-100 text-orange-800',
    returned_to_sender: 'bg-accent text-foreground/80',
};

function formatRupiah(amount: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
}

export default function FulfillmentPage({
    orders,
    filters,
    summary,
    pagination,
}: FulfillmentPageProps) {
    const { props } = usePage<{
        flash?: { success?: string; status?: string; error?: string };
        errors?: Record<string, string>;
    }>();

    const [activeModal, setActiveModal] = useState<ModalAction>(null);
    const [submitting, setSubmitting] = useState(false);
    const [courier, setCourier] = useState('jne');
    const [service, setService] = useState('REG');
    const [notes, setNotes] = useState('');

    const openModal = (modal: ModalAction) => {
        setActiveModal(modal);
        setCourier('jne');
        setService('REG');
        setNotes('');
    };

    const handleFilter = (status: string) => {
        router.get('/admin/fulfillment', status ? { status } : {}, {
            preserveState: true,
            replace: true,
        });
    };

    const handleStartProcessing = (order: FulfillmentOrderItem) => {
        setSubmitting(true);
        router.post(
            `/admin/fulfillment/orders/${order.order_number}/process`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleSubmitModal = (e: React.FormEvent) => {
        e.preventDefault();
        if (!activeModal) {
            return;
        }

        const { type, order } = activeModal;
        const base = `/admin/fulfillment/orders/${order.order_number}`;
        setSubmitting(true);

        const options = {
            preserveScroll: true,
            onSuccess: () => setActiveModal(null),
            onFinish: () => setSubmitting(false),
        };

        if (type === 'pack') {
            router.post(
                `${base}/pack`,
                { courier, service, packing_notes: notes || null },
                options,
            );
            return;
        }

        if (type === 'ship') {
            router.post(
                `${base}/ship`,
                { handover_notes: notes || null },
                options,
            );
            return;
        }

        if (type === 'fail-delivery') {
            router.post(`${base}/fail-delivery`, { reason: notes }, options);
            return;
        }

        if (type === 'return-to-sender') {
            router.post(
                `${base}/return-to-sender`,
                { reason: notes || null },
                options,
            );
            return;
        }

        router.post(`${base}/${type}`, { notes: notes || null }, options);
    };

    const flashSuccess = props.flash?.success ?? props.flash?.status;
    const errorMessage =
        props.flash?.error ??
        props.errors?.status ??
        Object.values(props.errors ?? {})[0];

    const renderPrimaryActions = (order: FulfillmentOrderItem) => (
        <div className="flex flex-wrap gap-2">
            {order.status === 'confirmed' && (
                <button
                    type="button"
                    disabled={submitting}
                    onClick={() => handleStartProcessing(order)}
                    className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90 disabled:opacity-50"
                >
                    Mulai Proses
                </button>
            )}

            {order.status === 'processing' && (
                <button
                    type="button"
                    onClick={() => openModal({ type: 'pack', order })}
                    className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                >
                    Packing & Buat Label
                </button>
            )}

            {order.status === 'packed' && (
                <button
                    type="button"
                    onClick={() => openModal({ type: 'ship', order })}
                    className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                >
                    Handover Kurir
                </button>
            )}

            {order.status === 'shipped' && (
                <>
                    <button
                        type="button"
                        onClick={() => openModal({ type: 'deliver', order })}
                        className="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-800"
                    >
                        Terkirim
                    </button>
                    <button
                        type="button"
                        onClick={() =>
                            openModal({ type: 'fail-delivery', order })
                        }
                        className="rounded-lg border border-red-300 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50"
                    >
                        Gagal Kirim
                    </button>
                </>
            )}

            {order.status === 'delivery_failed' && (
                <>
                    <button
                        type="button"
                        onClick={() => openModal({ type: 'reship', order })}
                        className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                    >
                        Kirim Ulang
                    </button>
                    <button
                        type="button"
                        onClick={() =>
                            openModal({ type: 'return-to-sender', order })
                        }
                        className="rounded-lg border border-orange-300 px-3 py-1.5 text-xs font-medium text-orange-800 hover:bg-orange-50"
                    >
                        Proses RTS
                    </button>
                </>
            )}

            {order.status === 'returning_to_sender' && (
                <button
                    type="button"
                    onClick={() => openModal({ type: 'receive-rts', order })}
                    className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                >
                    Terima Paket RTS
                </button>
            )}

            {order.shipment?.label_url && (
                <a
                    href={order.shipment.label_url}
                    target="_blank"
                    rel="noreferrer"
                    className="rounded-xl border border-input bg-card px-3 py-1.5 text-xs font-medium text-foreground/80 hover:bg-muted"
                >
                    Label
                </a>
            )}
        </div>
    );

    return (
        <>
            <Head title="Fulfillment Pengiriman" />

            <div className="flex flex-1 flex-col gap-4 p-4">
                <header>
                    <h1 className="text-2xl font-medium text-foreground md:text-3xl">
                        Fulfillment Berurutan
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Alur: confirmed → processing → packed (label) → shipped
                        (handover) → delivered. Order COD eligible dapat
                        diproses meski status pembayaran masih pending.
                    </p>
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

                <section className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    <div className="rounded-xl border border-border bg-card p-3">
                        <p className="text-xs text-muted-foreground">
                            Confirmed
                        </p>
                        <p className="mt-1 text-2xl font-bold text-amber-700">
                            {summary.confirmed}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-3">
                        <p className="text-xs text-muted-foreground">
                            Processing
                        </p>
                        <p className="mt-1 text-2xl font-bold text-sky-700">
                            {summary.processing}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-3">
                        <p className="text-xs text-muted-foreground">Packed</p>
                        <p className="mt-1 text-2xl font-bold text-indigo-700">
                            {summary.packed}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-3">
                        <p className="text-xs text-muted-foreground">Shipped</p>
                        <p className="mt-1 text-2xl font-bold text-purple-700">
                            {summary.shipped}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-3">
                        <p className="text-xs text-muted-foreground">
                            Gagal Kirim
                        </p>
                        <p className="mt-1 text-2xl font-bold text-red-700">
                            {summary.delivery_failed}
                        </p>
                    </div>
                </section>

                <nav
                    aria-label="Filter status fulfillment"
                    className="flex flex-wrap gap-2"
                >
                    {[
                        { key: '', label: 'Semua' },
                        { key: 'confirmed', label: 'Confirmed' },
                        { key: 'processing', label: 'Processing' },
                        { key: 'packed', label: 'Packed' },
                        { key: 'shipped', label: 'Shipped' },
                        { key: 'delivered', label: 'Delivered' },
                        { key: 'delivery_failed', label: 'Gagal Kirim' },
                        { key: 'returning_to_sender', label: 'RTS' },
                    ].map((tab) => (
                        <button
                            key={tab.key || 'all'}
                            type="button"
                            onClick={() => handleFilter(tab.key)}
                            className={`rounded-lg px-3 py-1.5 text-xs font-medium transition ${
                                filters.status === tab.key
                                    ? 'bg-primary text-white'
                                    : 'border border-border bg-card text-foreground/80 hover:bg-muted'
                            }`}
                        >
                            {tab.label}
                        </button>
                    ))}
                </nav>

                {orders.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-input bg-card p-8 text-center text-sm text-muted-foreground">
                        Belum ada pesanan pada tahap fulfillment ini.
                    </div>
                ) : (
                    <>
                        {/* Kartu Mobile (<768px) */}
                        <div className="space-y-3 lg:hidden">
                            {orders.map((order) => (
                                <article
                                    key={order.id}
                                    className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="min-w-0">
                                            <p className="font-semibold text-foreground">
                                                {order.order_number}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {order.customer_name}
                                            </p>
                                        </div>
                                        <span
                                            className={`shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                STATUS_BADGES[order.status] ??
                                                'bg-muted text-foreground'
                                            }`}
                                        >
                                            {order.status_label}
                                        </span>
                                    </div>

                                    <dl className="grid grid-cols-2 gap-2 text-xs">
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Pembayaran
                                            </dt>
                                            <dd className="font-medium uppercase">
                                                {order.payment_method} (
                                                {order.payment_status ??
                                                    'pending'}
                                                )
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Total
                                            </dt>
                                            <dd className="font-semibold">
                                                {formatRupiah(order.total)}
                                            </dd>
                                        </div>
                                        {order.shipment?.awb && (
                                            <div className="col-span-2">
                                                <dt className="text-muted-foreground">
                                                    Kurir / AWB
                                                </dt>
                                                <dd className="font-mono font-medium">
                                                    {order.shipment.courier.toUpperCase()}{' '}
                                                    — {order.shipment.awb}
                                                </dd>
                                            </div>
                                        )}
                                    </dl>

                                    {renderPrimaryActions(order)}
                                </article>
                            ))}
                        </div>

                        {/* Tabel Desktop (>=768px) */}
                        <div className="hidden overflow-x-auto rounded-xl border border-border bg-card lg:block">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-border bg-muted text-xs text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-4 py-3">Order</th>
                                        <th className="px-4 py-3">
                                            Pembayaran
                                        </th>
                                        <th className="px-4 py-3">
                                            Status Order
                                        </th>
                                        <th className="px-4 py-3">
                                            Pengiriman / AWB
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Total
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-neutral-200">
                                    {orders.map((order) => (
                                        <tr
                                            key={order.id}
                                            className="hover:bg-muted"
                                        >
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-foreground">
                                                    {order.order_number}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {order.customer_name}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-xs uppercase">
                                                <span className="font-semibold">
                                                    {order.payment_method}
                                                </span>
                                                <span className="ml-1 text-muted-foreground">
                                                    (
                                                    {order.payment_status ??
                                                        'pending'}
                                                    )
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                        STATUS_BADGES[
                                                            order.status
                                                        ] ??
                                                        'bg-muted text-foreground'
                                                    }`}
                                                >
                                                    {order.status_label}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                {order.shipment ? (
                                                    <div>
                                                        <div className="font-mono font-medium">
                                                            {order.shipment.courier.toUpperCase()}{' '}
                                                            —{' '}
                                                            {order.shipment.awb}
                                                        </div>
                                                        <div className="text-muted-foreground">
                                                            {
                                                                order.shipment
                                                                    .status_label
                                                            }
                                                        </div>
                                                    </div>
                                                ) : (
                                                    <span className="text-muted-foreground/70">
                                                        Belum dikemas
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right font-medium">
                                                {formatRupiah(order.total)}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <div className="flex justify-end">
                                                    {renderPrimaryActions(
                                                        order,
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
            </div>

            {pagination.last_page > 1 && (
                <nav
                    aria-label="Halaman fulfillment"
                    className="flex flex-wrap items-center justify-center gap-4 text-sm"
                >
                    {pagination.previous_url ? (
                        <Link
                            href={pagination.previous_url}
                            className="underline"
                        >
                            Sebelumnya
                        </Link>
                    ) : (
                        <span
                            aria-disabled="true"
                            className="text-muted-foreground/70"
                        >
                            Sebelumnya
                        </span>
                    )}
                    <span>
                        Halaman {pagination.current_page} dari{' '}
                        {pagination.last_page}
                    </span>
                    {pagination.next_url ? (
                        <Link href={pagination.next_url} className="underline">
                            Berikutnya
                        </Link>
                    ) : (
                        <span
                            aria-disabled="true"
                            className="text-muted-foreground/70"
                        >
                            Berikutnya
                        </span>
                    )}
                </nav>
            )}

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
                            {activeModal.type === 'pack' &&
                                'Packing & Buat Label Pengiriman'}
                            {activeModal.type === 'ship' &&
                                'Handover Paket ke Kurir'}
                            {activeModal.type === 'deliver' &&
                                'Konfirmasi Paket Terkirim'}
                            {activeModal.type === 'fail-delivery' &&
                                'Catat Gagal Kirim'}
                            {activeModal.type === 'return-to-sender' &&
                                'Mulai Proses RTS'}
                            {activeModal.type === 'receive-rts' &&
                                'Terima Paket RTS di Toko'}
                            {activeModal.type === 'reship' &&
                                'Kirim Ulang Pesanan'}
                        </h2>

                        <p className="text-xs text-muted-foreground">
                            Pesanan{' '}
                            <span className="font-semibold">
                                {activeModal.order.order_number}
                            </span>
                        </p>

                        {activeModal.type === 'pack' && (
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label
                                        htmlFor="fulfillment-courier"
                                        className="block text-xs font-medium text-foreground/80"
                                    >
                                        Kurir
                                    </label>
                                    <select
                                        id="fulfillment-courier"
                                        value={courier}
                                        onChange={(e) =>
                                            setCourier(e.target.value)
                                        }
                                        className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                    >
                                        <option value="jne">JNE</option>
                                        <option value="jnt">J&T</option>
                                        <option value="sicepat">SiCepat</option>
                                    </select>
                                </div>
                                <div>
                                    <label
                                        htmlFor="fulfillment-service"
                                        className="block text-xs font-medium text-foreground/80"
                                    >
                                        Layanan
                                    </label>
                                    <input
                                        id="fulfillment-service"
                                        type="text"
                                        value={service}
                                        onChange={(e) =>
                                            setService(e.target.value)
                                        }
                                        className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                                    />
                                </div>
                            </div>
                        )}

                        <div>
                            <label
                                htmlFor="fulfillment-notes"
                                className="block text-xs font-medium text-foreground/80"
                            >
                                {activeModal.type === 'fail-delivery'
                                    ? 'Alasan Gagal Kirim (Wajib)'
                                    : 'Catatan (Opsional)'}
                            </label>
                            <textarea
                                id="fulfillment-notes"
                                rows={3}
                                required={activeModal.type === 'fail-delivery'}
                                value={notes}
                                onChange={(e) => setNotes(e.target.value)}
                                className="mt-1 w-full rounded-xl border border-input bg-card px-3 py-2 text-sm"
                            />
                        </div>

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

FulfillmentPage.layout = {
    breadcrumbs: [
        {
            title: 'Fulfillment',
            href: '/admin/fulfillment',
        },
    ],
};
