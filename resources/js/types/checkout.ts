export type CartLine = {
    id: number;
    variant_id: number;
    sku: string;
    name: string;
    variant_label: string | null;
    /** Harga snapshot saat item ditambahkan; rupiah integer dari server. */
    unit_price: number;
    /** Harga aktif saat cart dibuka; rupiah integer dari server. */
    current_unit_price: number;
    qty: number;
    /** Subtotal per baris dari server (AD-10). */
    subtotal: number;
    available: boolean;
    in_stock: boolean;
    stock_available: number;
    over_stock: boolean;
    price_changed: boolean;
};

export type CartAdjustment = {
    line_id: number;
    name: string;
    previous_qty: number;
    new_qty: number;
};

/** Slot indikasi voucher; diisi modul Promotion pada Story 13.2. */
export type CartPromotion = {
    label: string;
    description: string | null;
};

export type CartSummary = {
    lines: CartLine[];
    item_count: number;
    /** Subtotal cart dari server (AD-10). */
    subtotal: number;
    has_unavailable_items: boolean;
    has_stock_issues: boolean;
    has_price_changes: boolean;
    promotion: CartPromotion | null;
    adjustments: CartAdjustment[];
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
