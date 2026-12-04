import type { OrderItem } from '@/types/order';
import { formatRupiah } from './format';

export function OrderItemsList({ items }: { items: OrderItem[] }) {
    return (
        <ul className="divide-y">
            {items.map((item) => (
                <li key={item.id} className="flex justify-between gap-4 py-3">
                    <div className="min-w-0">
                        <p className="font-medium">{item.product_name}</p>
                        <p className="text-xs text-muted-foreground">
                            {[item.variant_label, item.sku]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {item.quantity} × {formatRupiah(item.unit_price)}
                        </p>
                    </div>
                    <p className="shrink-0 text-sm font-medium">
                        {formatRupiah(item.line_total)}
                    </p>
                </li>
            ))}
        </ul>
    );
}
