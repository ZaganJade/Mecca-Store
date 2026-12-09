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

/** Status opname (FSD 5.3.6, App\Modules\Inventory\Domain\StockOpnameStatus). */
export type StockOpnameStatus =
    | 'draft'
    | 'submitted'
    | 'pending_approval'
    | 'applied'
    | 'rejected'
    | 'cancelled';

export type StockOpnameStatusOption = {
    value: StockOpnameStatus;
    label: string;
};

export type StockOpnameSummary = {
    id: number;
    code: string;
    status: StockOpnameStatus;
    status_label: string;
    notes: string | null;
    creator_name: string | null;
    decider_name: string | null;
    decision_reason: string | null;
    lines_count: number;
    variance_total: number;
    variance_value_total: number;
    submitted_at_display: string | null;
    decided_at_display: string | null;
    created_at_display: string | null;
};

export type StockOpnameLine = {
    id: number;
    sku: string | null;
    product_name: string | null;
    system_on_hand: number;
    counted_on_hand: number;
    variance: number;
    variance_value: number;
};

export type StockOpnameDetail = StockOpnameSummary & {
    lines: StockOpnameLine[];
};

export type OpnameBalanceOption = {
    variant_id: number;
    sku: string | null;
    product_name: string | null;
    on_hand: number;
};

/** Baris daftar stok menipis (Story 9.3, FR-025). */
export type LowStockBalance = {
    id: number;
    sku: string | null;
    product_name: string | null;
    available: number;
    /** Null = memakai ambang default Settings. */
    custom_threshold: number | null;
    threshold: number;
    is_low: boolean;
};
