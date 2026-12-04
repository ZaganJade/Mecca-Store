import type { OrderDetail } from '@/types/order';
import { formatRupiah } from './format';

export function OrderTotals({ order }: { order: OrderDetail }) {
    return (
        <dl className="space-y-2 text-sm">
            <div className="flex justify-between">
                <dt className="text-muted-foreground">Subtotal</dt>
                <dd>{formatRupiah(order.subtotal)}</dd>
            </div>
            {order.discount_total > 0 && (
                <div className="flex justify-between">
                    <dt className="text-muted-foreground">Diskon</dt>
                    <dd>-{formatRupiah(order.discount_total)}</dd>
                </div>
            )}
            <div className="flex justify-between">
                <dt className="text-muted-foreground">Ongkir</dt>
                <dd>{formatRupiah(order.shipping_fee)}</dd>
            </div>
            <div className="flex justify-between border-t pt-2 text-base font-semibold">
                <dt>Total</dt>
                <dd>{formatRupiah(order.total)}</dd>
            </div>
        </dl>
    );
}
