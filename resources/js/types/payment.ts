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