import type { OrderStatus } from '@/types/order';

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
    level_label: string | null;
    min_order_qty: number | null;
    /** Tanggal Y-m-d (Asia/Jakarta) untuk input form. */
    effective_from: string | null;
    effective_from_display: string | null;
    status_reason: string | null;
    applied_at_display: string;
    /** Riwayat status DAT-09; hanya dikirim di detail admin. */
    status_history?: AgentStatusHistoryEntry[];
};

export type AgentStatusHistoryEntry = {
    id: number;
    from_label: string | null;
    to_label: string;
    actor_name: string;
    reason: string | null;
    at_display: string;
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

/** Pagination Inertia standar (link Laravel). */
export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

/** Baris daftar pelanggan admin (FR-032, CustomerResource). */
export type Customer = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: 'customer' | 'agent';
    role_label: string;
    status: 'active' | 'inactive' | 'locked';
    status_label: string;
    orders_count: number;
    registered_at_display: string | null;
};

/** Catatan layanan pelanggan (append-only). */
export type CustomerServiceNote = {
    id: number;
    note: string;
    order_number: string | null;
    author_name: string | null;
    created_at_display: string | null;
};

/** Props AccountDashboardController (landing pelanggan/agen, AC-1.4). */
export type CustomerDashboardProps = {
    account: {
        name: string;
        email: string;
        role_label: string;
        agent_level: string | null;
    };
    orders: {
        active: number;
        awaiting_payment: number;
        recent: {
            order_number: string;
            status: OrderStatus;
            status_label: string;
            total: number;
            items_count: number;
            placed_at_display: string;
        }[];
    };
};
