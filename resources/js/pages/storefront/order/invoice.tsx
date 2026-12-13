import { Head } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import type { ReactNode } from 'react';
import { formatRupiah } from '@/components/order/format';
import { OrderStatusBadge } from '@/components/order/order-status-badge';
import { OrderTotals } from '@/components/order/order-totals';
import { Button } from '@/components/ui/button';
import type { OrderDetail } from '@/types/order';

/** Invoice cetak dari data snapshot order (FR-016, UC-008). */
export default function OrderInvoice({ order }: { order: OrderDetail }) {
    const address = order.shipping_address
        ? Object.values(order.shipping_address).filter(Boolean).join(', ')
        : null;

    return (
        <>
            <Head title={`Invoice ${order.invoice_number}`} />

            <div className="mx-auto max-w-2xl space-y-6 bg-background p-4 print:max-w-none print:p-0">
                <div className="flex justify-between gap-2 print:hidden">
                    <Button
                        variant="ghost"
                        onClick={() => window.history.back()}
                    >
                        <ArrowLeft className="size-4" aria-hidden />
                        Kembali
                    </Button>
                    <Button onClick={() => window.print()}>
                        <Printer className="size-4" aria-hidden />
                        Cetak invoice
                    </Button>
                </div>

                <header className="flex flex-col gap-4 border-b pb-4 sm:flex-row sm:justify-between">
                    <div>
                        <p className="text-lg font-semibold text-primary">
                            Mecca Store
                        </p>
                    </div>
                    <div className="sm:text-right">
                        <p className="text-xs text-muted-foreground">Invoice</p>
                        <p className="font-semibold">{order.invoice_number}</p>
                        <p className="text-sm text-muted-foreground">
                            Order {order.order_number}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {order.placed_at_display} WIB
                        </p>
                    </div>
                </header>

                <section className="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Ditagihkan kepada
                        </p>
                        <p className="font-medium">{order.customer_name}</p>
                        <p>{order.customer_email}</p>
                        {order.customer_phone && <p>{order.customer_phone}</p>}
                        {address && <p>{address}</p>}
                    </div>
                    <div className="sm:text-right">
                        <p className="text-xs text-muted-foreground">Status</p>
                        <OrderStatusBadge
                            status={order.status}
                            label={order.status_label}
                        />
                        <p className="mt-1">
                            {order.payment_method === 'cod'
                                ? 'Bayar di tempat (COD)'
                                : 'Pembayaran online'}
                        </p>
                    </div>
                </section>

                <table className="w-full text-sm">
                    <thead className="border-b text-left text-xs text-muted-foreground">
                        <tr>
                            <th className="py-2 font-medium">Produk</th>
                            <th className="py-2 text-right font-medium">Qty</th>
                            <th className="hidden py-2 text-right font-medium sm:table-cell print:table-cell">
                                Harga
                            </th>
                            <th className="py-2 text-right font-medium">
                                Jumlah
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {order.items.map((item) => (
                            <tr key={item.id}>
                                <td className="py-2">
                                    <p className="font-medium">
                                        {item.product_name}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {[item.variant_label, item.sku]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                </td>
                                <td className="py-2 text-right">
                                    {item.quantity}
                                </td>
                                <td className="hidden py-2 text-right sm:table-cell print:table-cell">
                                    {formatRupiah(item.unit_price)}
                                </td>
                                <td className="py-2 text-right">
                                    {formatRupiah(item.line_total)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>

                <div className="ml-auto max-w-xs">
                    <OrderTotals order={order} />
                </div>

                <p className="text-xs text-muted-foreground">
                    Invoice ini diterbitkan otomatis dari data order dan tidak
                    dapat diubah.
                </p>
            </div>
        </>
    );
}

// Layout polos tanpa navigasi agar rapi saat dicetak.
OrderInvoice.layout = (page: ReactNode) => (
    <div className="min-h-svh bg-background text-foreground">{page}</div>
);
