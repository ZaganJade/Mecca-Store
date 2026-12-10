import { formatRupiah } from './format';

export type OrderProfit = {
    item_revenue: number;
    refunded_item_amount: number;
    hpp_total: number;
    payment_fee: number | null;
    shipping_charged: number;
    shipping_actual: number | null;
    store_shipping_cost: number;
    other_costs: number;
    contribution_profit: number;
    hpp_complete: boolean;
    is_complete: boolean;
};

function Row({
    label,
    value,
    pending,
}: {
    label: string;
    value: number | null;
    pending?: boolean;
}) {
    return (
        <div className="flex justify-between">
            <dt className="text-muted-foreground">{label}</dt>
            <dd>
                {value === null || pending ? (
                    <span className="text-amber-700">belum diketahui</span>
                ) : (
                    formatRupiah(value)
                )}
            </dd>
        </div>
    );
}

/** Snapshot profit dari server (FR-031); angka tidak dihitung di client. */
export function OrderProfitCard({ profit }: { profit: OrderProfit }) {
    return (
        <section className="space-y-3 rounded-2xl border bg-card p-4 text-sm shadow-card">
            <div className="flex items-center justify-between">
                <h2 className="font-semibold">Contribution profit</h2>
                {!profit.is_complete && (
                    <span className="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-900">
                        Estimate
                    </span>
                )}
            </div>
            <dl className="space-y-1.5">
                <Row label="Omzet item" value={profit.item_revenue} />
                {profit.refunded_item_amount > 0 && (
                    <Row
                        label="Refund item"
                        value={-profit.refunded_item_amount}
                    />
                )}
                <Row label="HPP" value={profit.hpp_total} />
                {!profit.hpp_complete && (
                    <p className="text-xs text-amber-700">HPP incomplete</p>
                )}
                <Row label="Payment fee" value={profit.payment_fee} />
                <Row
                    label="Biaya ongkir toko"
                    value={profit.store_shipping_cost}
                    pending={profit.shipping_actual === null}
                />
                {profit.other_costs > 0 && (
                    <Row label="Biaya lain" value={profit.other_costs} />
                )}
                <div className="flex justify-between border-t pt-2 font-semibold">
                    <dt>Profit</dt>
                    <dd>{formatRupiah(profit.contribution_profit)}</dd>
                </div>
            </dl>
        </section>
    );
}
