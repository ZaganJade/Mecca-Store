import { Head, Link, router } from '@inertiajs/react';
import { Receipt } from 'lucide-react';
import type { ReactNode } from 'react';
import { formatRupiah } from '@/components/order/format';
import { OrderStatusBadge } from '@/components/order/order-status-badge';
import { Button } from '@/components/ui/button';
import StorefrontLayout from '@/layouts/storefront-layout';
import type { OrderSummary, Pagination } from '@/types/order';

export default function CustomerOrders({
    orders,
    pagination,
}: {
    orders: OrderSummary[];
    pagination: Pagination;
}) {
    const goTo = (page: number) =>
        router.get('/orders', { page }, { preserveScroll: true });

    return (
        <>
            <Head title="Pesanan saya" />

            <div className="mx-auto max-w-2xl space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Pesanan saya
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {pagination.total} pesanan
                    </p>
                </div>

                {orders.length === 0 ? (
                    <div className="space-y-3 rounded-2xl border border-dashed p-8 text-center">
                        <Receipt
                            className="mx-auto size-8 text-muted-foreground"
                            aria-hidden
                        />
                        <p className="text-sm text-muted-foreground">
                            Belum ada pesanan.
                        </p>
                        <Button asChild>
                            <Link href="/catalog">Mulai belanja</Link>
                        </Button>
                    </div>
                ) : (
                    <ul className="space-y-3">
                        {orders.map((order) => (
                            <li key={order.order_number}>
                                <Link
                                    href={`/orders/${order.order_number}`}
                                    className="block rounded-2xl border bg-card p-4 shadow-card transition-colors hover:border-primary focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="font-medium">
                                                {order.order_number}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {order.placed_at_display} WIB ·{' '}
                                                {order.items_count} produk
                                            </p>
                                        </div>
                                        <OrderStatusBadge
                                            status={order.status}
                                            label={order.status_label}
                                        />
                                    </div>
                                    <p className="mt-2 text-sm font-semibold">
                                        {formatRupiah(order.total)}
                                    </p>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {pagination.last_page > 1 && (
                    <div className="flex items-center justify-between">
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={pagination.current_page <= 1}
                            onClick={() => goTo(pagination.current_page - 1)}
                        >
                            Sebelumnya
                        </Button>
                        <span className="text-xs text-muted-foreground">
                            Halaman {pagination.current_page} dari{' '}
                            {pagination.last_page}
                        </span>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={
                                pagination.current_page >= pagination.last_page
                            }
                            onClick={() => goTo(pagination.current_page + 1)}
                        >
                            Berikutnya
                        </Button>
                    </div>
                )}
            </div>
        </>
    );
}

CustomerOrders.layout = (page: ReactNode) => (
    <StorefrontLayout>{page}</StorefrontLayout>
);
