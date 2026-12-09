export type CodSettlementStatus =
    | 'awaiting_collection'
    | 'collected'
    | 'settled'
    | 'discrepancy'
    | 'failed';

export interface CodSettlementItem {
    id: number;
    payment_id: number;
    order_id: number;
    order_number: string;
    provider_ref: string | null;
    payment_status: string;
    courier_code: string | null;
    expected_amount: number;
    collected_amount: number | null;
    settled_amount: number | null;
    discrepancy_amount: number;
    status: CodSettlementStatus;
    settlement_reference: string | null;
    discrepancy_reason: string | null;
    reconciliation_notes: string | null;
    collected_at: string | null;
    settled_at: string | null;
    reconciled_at: string | null;
    created_at: string | null;
}

export interface CodSettlementSummary {
    awaiting_collection: number;
    collected: number;
    discrepancy: number;
    settled: number;
}

export interface CodSettlementPageProps {
    settlements: CodSettlementItem[];
    canReconcile: boolean;
    pagination: {
        page: number;
        last_page: number;
        previous_url: string | null;
        next_url: string | null;
    };
    filters: {
        status: string;
    };
    settlementTolerance: number;
    summary: CodSettlementSummary;
}
export type RefundStatus = 'processing' | 'succeeded' | 'failed';

export type RefundChannel = 'gateway' | 'manual_transfer';

export type RefundApprovalStatus = 'pending' | 'approved' | 'rejected';

export interface RefundManualTransferDetails {
    bank_name?: string | null;
    account_number?: string | null;
    account_holder?: string | null;
}

export interface RefundItem {
    id: number;
    refund_number: string;
    payment_id: number;
    order_id: number;
    order_number: string;
    payment_method: string;
    payment_status: string;
    return_id: number | null;
    return_number: string | null;
    idempotency_key: string;
    channel: RefundChannel;
    channel_label: string;
    provider: string;
    provider_refund_ref: string | null;
    manual_transfer_reference: string | null;
    manual_transfer_details: RefundManualTransferDetails | null;
    status: RefundStatus;
    status_label: string;
    amount: number;
    reason: string;
    attempt_count: number;
    failure_reason: string | null;
    reconciliation_item_id: number | null;
    reconciliation_status: string | null;
    requested_by_name: string | null;
    approved_by_name: string | null;
    approved_at: string | null;
    succeeded_at: string | null;
    failed_at: string | null;
    created_at: string;
}

export interface RefundApprovalItem {
    id: number;
    payment_id: number;
    order_id: number;
    order_number: string;
    payment_method: string;
    return_id: number | null;
    return_number: string | null;
    idempotency_key: string;
    channel: RefundChannel;
    channel_label: string;
    amount: number;
    threshold_snapshot: number;
    status: RefundApprovalStatus;
    reason: string;
    manual_transfer_details: RefundManualTransferDetails | null;
    requested_by_name: string | null;
    decided_by_name: string | null;
    decision_notes: string | null;
    decided_at: string | null;
    created_at: string;
}

export interface EligibleRefundPaymentItem {
    id: number;
    order_id: number;
    order_number: string;
    method: string;
    is_cod: boolean;
    paid_amount: number;
    remaining_eligible_amount: number;
}

export interface RefundSummaryStats {
    processing: number;
    succeeded: number;
    failed: number;
    pending_approvals: number;
}

export interface RefundsPageProps {
    refunds: RefundItem[];
    pendingApprovals: RefundApprovalItem[];
    eligiblePayments: EligibleRefundPaymentItem[];
    pagination: {
        page: number;
        last_page: number;
        previous_url: string | null;
        next_url: string | null;
    };
    filters: {
        status: string;
        channel: string;
    };
    approvalThreshold: number;
    canApprove: boolean;
    summary: RefundSummaryStats;
}

/** Baris payment di halaman admin (PaymentResource, Story 6.5). */
export interface PaymentListItem {
    id: number;
    order_number: string;
    provider: string;
    method: string;
    status: string;
    amount: number;
    refunded_amount: number;
    provider_ref: string | null;
    expires_at: string | null;
    paid_at: string | null;
    created_at: string;
}

/** Ringkasan webhook tanpa payload mentah (PaymentEventResource). */
export interface PaymentEventItem {
    id: number;
    provider: string;
    provider_event_id: string;
    provider_ref: string | null;
    event_type: string;
    amount: number | null;
    status: string;
    error_message: string | null;
    occurred_at: string | null;
}

/** Item rekonsiliasi terbuka (ReconciliationItemResource). */
export interface ReconciliationItemRow {
    id: number;
    reason: string;
    provider: string;
    provider_ref: string | null;
    payment_id: number | null;
    payment_status: string | null;
    order_number: string | null;
    expected_amount: number | null;
    received_amount: number | null;
    notes: string | null;
    can_mark_paid: boolean;
    created_at: string;
}

export interface PaymentIndexPageProps {
    payments: {
        data: PaymentListItem[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    reconciliationItems: ReconciliationItemRow[];
    events: PaymentEventItem[];
    canResolve: boolean;
    filters: { status: string };
    statuses: string[];
}
