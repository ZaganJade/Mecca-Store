export type CartLine = {
    id: number;
    variant_id: number;
    sku: string;
    name: string;
    variant_label: string | null;
    /** Rupiah integer dari server; React hanya memformat (AD-10). */
    unit_price: number;
    qty: number;
    /** Subtotal per baris dari server (AD-10). */
    subtotal: number;
    available: boolean;
};

export type CartSummary = {
    lines: CartLine[];
    item_count: number;
    /** Subtotal cart dari server (AD-10). */
    subtotal: number;
    has_unavailable_items: boolean;
};

export type CartPageProps = {
    cart: CartSummary;
    max_qty: number;
};

export type CodRejectionReason = {
    code:
        | 'area_not_covered'
        | 'above_max_value'
        | 'product_not_eligible'
        | 'too_many_failed_deliveries';
    message: string;
};

export type CodEligibility = {
    available: boolean;
    reasons: CodRejectionReason[];
    max_order_value: number | null;
};
