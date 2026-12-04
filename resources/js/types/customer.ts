export type CustomerAddress = {
    id: number;
    label: string;
    recipient_name: string;
    phone: string;
    address_line: string;
    district: string | null;
    city: string;
    province: string;
    postal_code: string;
    is_default: boolean;
};

/** Status agen FSD 5.3.6 (App\Modules\Customer\Domain\AgentStatus). */
export type AgentStatus = 'pending' | 'active' | 'suspended' | 'rejected';

export type AgentStatusOption = {
    value: AgentStatus;
    label: string;
};

/** Props AgentProfileResource (admin dan halaman pengajuan agen). */
export type AgentApplication = {
    id: number;
    name?: string;
    email?: string;
    business_name: string;
    phone: string;
    city: string;
    sales_channel: string;
    status: AgentStatus;
    status_label: string;
    allowed_next: AgentStatusOption[];
    level: string | null;
    min_order_qty: number | null;
    effective_from: string | null;
    status_reason: string | null;
    applied_at_display: string;
};

/** Baris `agent_levels` (fixture PRD 12A: Silver, Gold). */
export type AgentLevel = {
    code: string;
    label: string;
    /** Diskon dari harga retail dalam basis poin (AD-10). */
    discount_bps: number;
    /** Minimum order per level dalam pcs. */
    min_order_qty: number;
    stock_visibility: 'quantity' | 'status';
};
