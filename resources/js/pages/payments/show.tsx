import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

interface OrderSummary {
    order_number: string;
    status: string;
    payment_method: string;
    total: number;
    expires_at: string | null;
}

interface PaymentData {
    id: number;
    provider: string;
    method: string;
    status: string;
    amount: number;
    provider_ref: string | null;
    payment_url: string | null;
    instructions: Record<string, string | number | null> | null;
    expires_at: string | null;
    paid_at: string | null;
    failure_reason: string | null;
}

interface Props {
    order: OrderSummary;
    payment: PaymentData | null;
    create_url: string | null;
}

function formatRupiah(amount: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
}

export default function PaymentShow({ order, payment, create_url }: Props) {
    const [submitting, setSubmitting] = useState(false);
    const { props } = usePage<{
        flash?: { status?: string; error?: string };
    }>();

    const handleCreateCharge = () => {
        if (!create_url) return;
        setSubmitting(true);
        router.post(
            create_url,
            {},
            {
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="min-h-screen bg-neutral-50 px-4 py-6 text-neutral-900">
            <Head title={`Pembayaran ${order.order_number}`} />

            <main className="mx-auto max-w-lg space-y-4">
                <header className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <p className="text-xs font-medium tracking-wide text-neutral-500 uppercase">
                        Instruksi Pembayaran
                    </p>
                    <h1 className="mt-1 text-lg font-semibold">
                        {order.order_number}
                    </h1>
                    <p className="mt-2 text-2xl font-bold text-[#7A1C2E]">
                        {formatRupiah(order.total)}
                    </p>
                </header>

                {props.flash?.status && (
                    <div
                        role="status"
                        className="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800"
                    >
                        {props.flash.status}
                    </div>
                )}

                {props.flash?.error && (
                    <div
                        role="alert"
                        className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"
                    >
                        {props.flash.error}
                    </div>
                )}

                {payment === null ? (
                    <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <p className="text-sm text-neutral-600">
                            Instruksi pembayaran belum dibuat untuk pesanan ini.
                        </p>
                        <button
                            type="button"
                            disabled={submitting || !create_url}
                            onClick={handleCreateCharge}
                            className="mt-4 w-full rounded-lg bg-[#7A1C2E] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#5E1422] disabled:opacity-50"
                        >
                            {submitting
                                ? 'Membuat instruksi...'
                                : 'Buat Instruksi Pembayaran'}
                        </button>
                    </section>
                ) : (
                    <section className="space-y-3 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <div className="flex items-center justify-between">
                            <span className="text-sm text-neutral-500">
                                Status Pembayaran
                            </span>
                            <span className="rounded-full bg-neutral-100 px-3 py-1 text-xs font-semibold text-neutral-800 uppercase">
                                {payment.status}
                            </span>
                        </div>

                        {payment.provider_ref && (
                            <div className="flex items-center justify-between text-sm">
                                <span className="text-neutral-500">
                                    Referensi
                                </span>
                                <span className="font-mono font-medium">
                                    {payment.provider_ref}
                                </span>
                            </div>
                        )}

                        {payment.instructions?.virtual_account && (
                            <div className="rounded-lg bg-neutral-50 p-3">
                                <p className="text-xs text-neutral-500">
                                    Nomor Virtual Account
                                </p>
                                <p className="mt-1 font-mono text-lg font-bold tracking-wider">
                                    {String(
                                        payment.instructions.virtual_account,
                                    )}
                                </p>
                            </div>
                        )}

                        {payment.failure_reason && (
                            <p className="text-sm text-red-700">
                                {payment.failure_reason}
                            </p>
                        )}

                        <p className="text-xs text-neutral-500">
                            Status pembayaran hanya akan berubah menjadi lunas
                            setelah verifikasi resmi dari payment gateway.
                        </p>

                        {create_url &&
                            ['initiated', 'failed', 'expired'].includes(
                                payment.status,
                            ) && (
                                <button
                                    type="button"
                                    disabled={submitting}
                                    onClick={handleCreateCharge}
                                    className="w-full rounded-lg bg-[#7A1C2E] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#5E1422] disabled:opacity-50"
                                >
                                    {submitting
                                        ? 'Memproses...'
                                        : 'Buat Ulang Instruksi Pembayaran'}
                                </button>
                            )}
                    </section>
                )}
            </main>
        </div>
    );
}
