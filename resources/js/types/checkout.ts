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
    /** Null bila level agen hanya boleh melihat status stok (PRD §12A). */
    stock_available: number | null;
    over_stock: boolean;
    price_changed: boolean;
    stock_status: 'in_stock' | 'low' | 'sold_out';
    /** Harga retail aktif; dicoret bila harga agen berlaku. */
    retail_unit_price: number;
    agent_price: boolean;
};

export type CartAgent = {
    level_label: string;
    min_order_qty: number;
    total_qty: number;
    /** Pesan minimum order dari server; kosong bila terpenuhi. */
    violations: string[];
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
    /** Aturan agen active; null untuk pelanggan biasa. */
    agent: CartAgent | null;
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

export type ShippingRate = {
    courier: string;
    service: string;
    cost: number;
    etd_days: string;
    /** Dihitung server per tarif; React hanya menampilkannya (AD-10). */
    cod_eligible: boolean;
};

export type CheckoutAddress = {
    recipient_name: string;
    phone: string;
    address_line: string;
    city: string;
    province: string;
    postal_code: string;
    area_code?: string;
};

export type CheckoutPageProps = {
    step: 'address' | 'shipping' | 'review';
    addresses: (CheckoutAddress & { id: number; label: string })[];
    draft: {
        customer_name: string;
        customer_email: string;
        address: CheckoutAddress;
    } | null;
    selection: {
        courier: string;
        service: string;
        payment_method: 'online' | 'cod';
        voucher_codes?: string[];
    } | null;
    preview: {
        lines: {
            sku_id: number;
            sku: string;
            product_name: string;
            variant_label: string | null;
            quantity: number;
            unit_price: number;
            /** Diskon teralokasi dari server (AD-10). */
            discount_amount: number;
            line_total: number;
        }[];
        subtotal: number;
        discount_total: number;
        shipping_fee: number;
        total: number;
        /** Kode voucher yang benar-benar dipakai pada perhitungan server. */
        voucher_codes: string[];
        rates: ShippingRate[];
        cod_eligible: boolean;
    };
    identity: { name: string | null; email: string | null };
    /** Batas stacking dari setting `promo.max_vouchers`. */
    max_vouchers: { item: number; free_shipping: number };
    can_place_order: boolean;
    checkout_token: string | null;
};
