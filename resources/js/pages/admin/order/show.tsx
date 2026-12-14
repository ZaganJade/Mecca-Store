import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    CancelOrderDialog,
    HoldOrderDialog,
} from '@/components/order/cancel-order-dialog';
import { OrderHistory } from '@/components/order/order-history';
import { OrderItemsList } from '@/components/order/order-items-list';
import { OrderStatusBadge } from '@/components/order/order-status-badge';
import { OrderTotals } from '@/components/order/order-totals';
import AdminLayout from '@/layouts/admin-layout';
import type { OrderDetail } from '@/types/order';

export default function AdminOrderShow({
    order,
    cancellation,
    hold,
}: {
    order: OrderDetail;
    cancellation: { allowed: boolean; owner_exception: boolean };
    hold: { can_hold: boolean; can_release: boolean };
}) {
    const address = order.shipping_address
        ? Object.values(order.shipping_address).filter(Boolean).join(', ')
        : null;

    return (
        <>
            <Head title={`Order ${order.order_number}`} />

            <div className="space-y-4">
                <Link
                    href="/admin/orders"
                    className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    Semua pesanan
                </Link>
                <Link href="/admin/returns" className="block text-sm underline">
                    Review retur
                </Link>

                <div className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            {order.order_number}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Invoice {order.invoice_number} ·{' '}
                            {order.placed_at_display} WIB
                        </p>
                        {order.kind === 'replacement' && (
                            <p className="text-sm font-medium text-primary">
                                Order pengganti retur · tidak dihitung sebagai
                                penjualan
                            </p>
                        )}
                    </div>
                    <OrderStatusBadge
                        status={order.status}
                        label={order.status_label}
                    />
                </div>

                <div className="flex flex-col gap-2 sm:flex-row">
                    {(hold.can_hold || hold.can_release) && (
                        <HoldOrderDialog
                            action={`/admin/orders/${order.order_number}/${hold.can_release ? 'release' : 'hold'}`}
                            orderNumber={order.order_number}
                            release={hold.can_release}
                        />
                    )}
                    {(cancellation.allowed || cancellation.owner_exception) && (
                        <CancelOrderDialog
                            action={`/admin/orders/${order.order_number}/cancel`}
                            orderNumber={order.order_number}
                            ownerException={cancellation.owner_exception}
                            triggerLabel={
                                cancellation.owner_exception
                                    ? 'Batalkan (pengecualian owner)'
                                    : 'Batalkan order'
                            }
                        />
                    )}
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    <section className="rounded-2xl border bg-card p-4 shadow-card lg:col-span-2">
                        <h2 className="mb-1 text-sm font-semibold">
                            Isi pesanan
                        </h2>
                        <OrderItemsList items={order.items} />
                        <div className="border-t pt-3">
                            <OrderTotals order={order} />
                        </div>
                    </section>

                    <div className="space-y-4">
                        <section className="space-y-1 rounded-2xl border bg-card p-4 text-sm shadow-card">
                            <h2 className="mb-2 font-semibold">Pelanggan</h2>
                            <p className="font-medium">{order.customer_name}</p>
                            <p>{order.customer_email}</p>
                            {order.customer_phone && (
                                <p>{order.customer_phone}</p>
                            )}
                            {address && (
                                <p className="text-muted-foreground">
                                    {address}
                                </p>
                            )}
                            <p className="pt-2 text-muted-foreground">
                                {order.payment_method === 'cod'
                                    ? 'COD'
                                    : 'Pembayaran online'}
                            </p>
                        </section>

                        <section className="rounded-2xl border bg-card p-4 shadow-card">
                            <h2 className="mb-3 text-sm font-semibold">
                                Riwayat status
                            </h2>
                            <OrderHistory history={order.history} />
                        </section>
                    </div>
                </div>
            </div>
        </>
    );
}

AdminOrderShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
