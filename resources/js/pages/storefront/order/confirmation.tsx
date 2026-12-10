import { Head, Link } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { formatRupiah } from '@/components/order/format';
import { OrderItemsList } from '@/components/order/order-items-list';
import { OrderStatusBadge } from '@/components/order/order-status-badge';
import { OrderTotals } from '@/components/order/order-totals';
import { Button } from '@/components/ui/button';
import StorefrontLayout from '@/layouts/storefront-layout';
import type { OrderDetail } from '@/types/order';

export default function OrderConfirmation({
    order,
    invoice_url,
    payment_url,
}: {
    order: OrderDetail;
    invoice_url: string;
    payment_url: string | null;
}) {
    return (
        <>
            <Head title={`Order ${order.order_number}`} />

            <div className="mx-auto max-w-xl space-y-6">
                <section className="space-y-2 text-center">
                    <CheckCircle2
                        className="mx-auto size-10 text-primary"
                        aria-hidden
                    />
                    <p className="text-xs font-semibold tracking-wide text-primary uppercase">
                        Order dibuat
                    </p>
                    <h1 className="text-3xl font-medium">
                        Terima kasih, {order.customer_name}.
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Nomor order <strong>{order.order_number}</strong> dengan
                        invoice <strong>{order.invoice_number}</strong>.
                    </p>
                </section>

                <section className="space-y-4 rounded-2xl border bg-card p-4 shadow-card">
                    <div className="flex items-center justify-between gap-3">
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Invoice
                            </p>
                            <p className="font-medium">
                                {order.invoice_number}
                            </p>
                        </div>
                        <OrderStatusBadge
                            status={order.status}
                            label={order.status_label}
                        />
                    </div>

                    {order.status === 'pending_payment' &&
                        order.expires_at_display && (
                            <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                                Selesaikan pembayaran{' '}
                                {formatRupiah(order.total)} sebelum{' '}
                                {order.expires_at_display} WIB.
                            </p>
                        )}

                    <OrderItemsList items={order.items} />
                    <OrderTotals order={order} />
                </section>

                <div className="flex flex-col gap-2 sm:flex-row">
                    {payment_url && (
                        <Button asChild className="flex-1">
                            <a href={payment_url}>Bayar sekarang</a>
                        </Button>
                    )}
                    <Button
                        asChild
                        variant={payment_url ? 'outline' : 'default'}
                        className="flex-1"
                    >
                        <a href={invoice_url}>Lihat invoice</a>
                    </Button>
                    <Button asChild variant="outline" className="flex-1">
                        <Link href="/">Lanjut belanja</Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

OrderConfirmation.layout = (page: ReactNode) => (
    <StorefrontLayout>{page}</StorefrontLayout>
);
