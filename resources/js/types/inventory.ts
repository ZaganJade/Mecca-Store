export type StockBalance = {
    id: number;
    sku: string | null;
    product_name: string | null;
    on_hand: number;
    reserved: number;
    available: number;
};

export type StockMovementType =
    | 'IN'
    | 'OUT'
    | 'RESERVE'
    | 'RELEASE'
    | 'ADJUST'
    | 'RETURN';

export type StockMovement = {
    id: number;
    sku: string | null;
    product_name: string | null;
    type: StockMovementType;
    type_label: string;
    quantity: number;
    balance_after: number;
    reference_type: string | null;
    reference_id: number | null;
    actor_name: string | null;
    reason: string | null;
    created_at: string | null;
};

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
};
