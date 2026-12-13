import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import { CancelOrderDialog } from '@/components/order/cancel-order-dialog';
import { OrderHistory } from '@/components/order/order-history';
import { OrderItemsList } from '@/components/order/order-items-list';
import { OrderStatusBadge } from '@/components/order/order-status-badge';
import { OrderTotals } from '@/components/order/order-totals';
import { Button } from '@/components/ui/button';
import StorefrontLayout from '@/layouts/storefront-layout';
import type { OrderDetail, OrderStatus } from '@/types/order';

/** Status saat pelanggan bisa memantau kemas/kirim (FR-019); sebelum itu belum ada resi. */
const TRACKABLE: OrderStatus[] = [
    'processing',
    'packed',
    'shipped',
    'delivered',
    'completed',
    'delivery_failed',
    'returning_to_sender',
    'returned_to_sender',
];

export default function CustomerOrderShow({
    order,
    can_cancel,
}: {
    order: OrderDetail;
    can_cancel: boolean;
}) {
    return (
        <>
            <Head title={`Order ${order.order_number}`} />

            <div className="mx-auto max-w-2xl space-y-4">
                <Link
                    href="/orders"
                    className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    Semua pesanan
                </Link>

                <div className="flex items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            {order.order_number}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {order.placed_at_display} WIB
                        </p>
                    </div>
                    <OrderStatusBadge
                        status={order.status}
                        label={order.status_label}
                    />
                </div>

                <section className="rounded-2xl border bg-card p-4 shadow-card">
                    <h2 className="mb-1 text-sm font-semibold">Isi pesanan</h2>
                    <OrderItemsList items={order.items} />
                    <div className="border-t pt-3">
                        <OrderTotals order={order} />
                    </div>
                </section>

                <section className="rounded-2xl border bg-card p-4 shadow-card">
                    <h2 className="mb-3 text-sm font-semibold">
                        Perjalanan pesanan
                    </h2>
                    <OrderHistory history={order.history} />
                </section>

                {order.status === 'pending_payment' &&
                    order.payment_method === 'online' && (
                        <Button asChild size="lg" className="w-full">
                            <Link
                                href={`/orders/${order.order_number}/payment`}
                            >
                                Bayar sekarang
                            </Link>
                        </Button>
                    )}

                <div className="flex flex-col gap-2 sm:flex-row">
                    {TRACKABLE.includes(order.status) && (
                        <Button asChild variant="outline" className="min-h-11">
                            <Link
                                href={`/orders/${order.order_number}/tracking`}
                            >
                                Lacak pengiriman
                            </Link>
                        </Button>
                    )}
                    <Button asChild variant="outline" className="min-h-11">
                        <Link href="/returns">Retur saya</Link>
                    </Button>
                    {order.status === 'delivered' && (
                        <Button asChild variant="outline" className="min-h-11">
                            <Link
                                href={`/orders/${order.order_number}/returns/create`}
                            >
                                Ajukan retur
                            </Link>
                        </Button>
                    )}
                    <Button asChild className="flex-1">
                        <Link href={`/orders/${order.order_number}/invoice`}>
                            Lihat invoice {order.invoice_number}
                        </Link>
                    </Button>
                    {can_cancel && (
                        <CancelOrderDialog
                            action={`/orders/${order.order_number}/cancel`}
                            orderNumber={order.order_number}
                        />
                    )}
                </div>
            </div>
        </>
    );
}

CustomerOrderShow.layout = (page: ReactNode) => (
    <StorefrontLayout>{page}</StorefrontLayout>
);
