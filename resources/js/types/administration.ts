/** Satu baris activity log (FR-042, ActivityLogResource). */
export type ActivityLogEntry = {
    id: string;
    action: string;
    object_type: string;
    object_id: string | null;
    actor_name: string | null;
    actor_role: string | null;
    before_state: Record<string, unknown> | null;
    after_state: Record<string, unknown> | null;
    reason: string | null;
    ip_address_masked: string | null;
    created_at_display: string | null;
    created_at: string;
};

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};
