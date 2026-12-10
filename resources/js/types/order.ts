export type OrderStatus =
    | 'pending_payment'
    | 'confirmed'
    | 'on_hold'
    | 'processing'
    | 'packed'
    | 'shipped'
    | 'delivered'
    | 'completed'
    | 'delivery_failed'
    | 'returning_to_sender'
    | 'returned_to_sender'
    | 'cancelled'
    | 'expired';

export type OrderSummary = {
    order_number: string;
    invoice_number: string | null;
    customer_name: string;
    status: OrderStatus;
    status_label: string;
    payment_method: 'online' | 'cod';
    total: number;
    items_count?: number;
    placed_at: string;
    placed_at_display: string;
};

export type OrderItem = {
    id: number;
    sku: string;
    product_name: string;
    variant_label: string | null;
    quantity: number;
    unit_price: number;
    discount_amount: number;
    line_total: number;
};

export type OrderHistoryEntry = {
    id: number;
    transition: string;
    to_status: OrderStatus;
    to_status_label: string;
    actor_type: 'system' | 'customer' | 'admin' | 'owner';
    reason: string | null;
    is_exception: boolean;
    created_at_display: string;
};

export type OrderDetail = Omit<OrderSummary, 'items_count'> & {
    kind: 'sale' | 'replacement';
    kind_label: string;
    customer_email: string;
    customer_phone: string | null;
    shipping_address: Record<string, string> | null;
    subtotal: number;
    discount_total: number;
    shipping_fee: number;
    expires_at_display: string | null;
    items: OrderItem[];
    history: OrderHistoryEntry[];
};

export type Pagination = {
    current_page: number;
    last_page: number;
    total: number;
};
