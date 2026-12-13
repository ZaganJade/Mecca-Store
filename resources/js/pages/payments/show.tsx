import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import { formatRupiah } from '@/components/order/format';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

interface OrderSummary {
    order_number: string;
    status: string;
    payment_method: string;
    total: number;
    expires_at: string | null;
    expires_at_display: string | null;
    detail_url: string | null;
}

interface PaymentData {
    id: number;
    provider: string;
    method: string;
    status: string;
    status_label: string;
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

    const canRecreate =
        create_url !== null &&
        payment !== null &&
        ['initiated', 'failed', 'expired'].includes(payment.status);

    return (
        <>
            <Head title={`Pembayaran ${order.order_number}`} />

            <div className="mx-auto max-w-lg space-y-4">
                {order.detail_url && (
                    <Link
                        href={order.detail_url}
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" aria-hidden />
                        Detail pesanan
                    </Link>
                )}

                <header className="rounded-3xl border bg-card p-5 shadow-card">
                    <p className="text-xs font-medium text-muted-foreground">
                        Instruksi pembayaran
                    </p>
                    <h1 className="mt-1 text-2xl font-medium">
                        {order.order_number}
                    </h1>
                    <p className="mt-2 text-2xl font-semibold text-primary">
                        {formatRupiah(order.total)}
                    </p>
                    {order.expires_at_display &&
                        order.status === 'pending_payment' && (
                            <p className="mt-2 text-sm text-muted-foreground">
                                Bayar sebelum {order.expires_at_display} WIB.
                            </p>
                        )}
                </header>

                {props.flash?.status && (
                    <div
                        role="status"
                        className="rounded-2xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900"
                    >
                        {props.flash.status}
                    </div>
                )}

                {props.flash?.error && (
                    <div
                        role="alert"
                        className="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-800"
                    >
                        {props.flash.error}
                    </div>
                )}

                {payment === null ? (
                    <section className="space-y-4 rounded-3xl border bg-card p-5 shadow-card">
                        <p className="text-sm text-muted-foreground">
                            {create_url
                                ? 'Instruksi pembayaran belum dibuat untuk pesanan ini.'
                                : 'Pesanan ini tidak lagi menerima pembayaran online.'}
                        </p>
                        {create_url && (
                            <Button
                                className="w-full"
                                size="lg"
                                disabled={submitting}
                                onClick={handleCreateCharge}
                            >
                                {submitting && <Spinner />}
                                Buat instruksi pembayaran
                            </Button>
                        )}
                    </section>
                ) : (
                    <section className="space-y-3 rounded-3xl border bg-card p-5 shadow-card">
                        <div className="flex items-center justify-between gap-3">
                            <span className="text-sm text-muted-foreground">
                                Status pembayaran
                            </span>
                            <span className="rounded-full bg-secondary px-3 py-1 text-xs font-semibold text-secondary-foreground">
                                {payment.status_label}
                            </span>
                        </div>

                        {payment.provider_ref && (
                            <div className="flex items-center justify-between gap-3 text-sm">
                                <span className="text-muted-foreground">
                                    Referensi
                                </span>
                                <span className="font-mono font-medium break-all">
                                    {payment.provider_ref}
                                </span>
                            </div>
                        )}

                        {payment.instructions?.virtual_account && (
                            <div className="rounded-2xl bg-muted p-3">
                                <p className="text-xs text-muted-foreground">
                                    Nomor virtual account
                                </p>
                                <p className="mt-1 font-mono text-lg font-bold tracking-wider">
                                    {String(
                                        payment.instructions.virtual_account,
                                    )}
                                </p>
                            </div>
                        )}

                        {payment.failure_reason && (
                            <p className="text-sm text-destructive">
                                {payment.failure_reason}
                            </p>
                        )}

                        <p className="text-xs text-muted-foreground">
                            Status berubah menjadi lunas otomatis setelah
                            konfirmasi resmi dari payment gateway.
                        </p>

                        {canRecreate && (
                            <Button
                                className="w-full"
                                disabled={submitting}
                                onClick={handleCreateCharge}
                            >
                                {submitting && <Spinner />}
                                Buat ulang instruksi pembayaran
                            </Button>
                        )}
                    </section>
                )}
            </div>
        </>
    );
}
