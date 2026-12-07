export type ReturnFormOrder = {
    order_number: string;
    window_expires_at: string;
    items: {
        id: number;
        sku: string;
        name: string;
        eligible_quantity: number;
    }[];
};

export type ReturnCase = {
    return_number: string;
    status: string;
    status_label: string;
    reason_code: string;
    reason: string;
    requested_resolution: string;
    resolution: string | null;
    requires_physical_return: boolean | null;
    decision_reason: string | null;
    inspection_result: string | null;
    restock_decision: string | null;
    resolution_reference: string | null;
    restock_pending: boolean;
    upload_limits: { max_files: number; max_mb: number };
    actions: {
        reply: boolean;
        ship_back: boolean;
        cancel: boolean;
        review: boolean;
        receive: boolean;
        inspect: boolean;
        prepare_replacement: boolean;
    };
    return_awb: string | null;
    window_expires_at: string;
    response_due_at: string | null;
    ship_back_due_at: string | null;
    items: {
        id: number;
        sku: string;
        name: string;
        quantity: number;
        eligible_item_amount: number;
        inspection: {
            result: string;
            result_label: string;
            notes: string | null;
            restocked: boolean;
            restock_pending: boolean;
            movement_reference: string | null;
        } | null;
    }[];
    evidence: { id: number; url: string | null }[];
    replacements: {
        replacement_number: string;
        status: string;
        status_label: string;
        order_number: string | null;
        shipment_reference: string | null;
        movement_reference: string | null;
        quantity: number;
    }[];
    history: {
        transition: string;
        status: string;
        status_label: string;
        reason: string | null;
        occurred_at: string;
    }[];
};

export type ReturnList = {
    data: { return_number: string; status: string; status_label: string }[];
    prev_page_url: string | null;
    next_page_url: string | null;
};
