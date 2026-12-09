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

/** Metadata yang diizinkan oleh QueueJobFailureResource (Story 18.1). */
export type QueueJobFailureEntry = {
    correlation_id: string;
    job_name: string;
    queue: string;
    object_type: string | null;
    object_id: string | null;
    attempts: number;
    error_type: string;
    failed_at: string;
};

/** Satu field setting PRD §12A di halaman Settings owner (Story 15.1). */
export type SettingFieldType =
    | 'int'
    | 'money'
    | 'bps'
    | 'text'
    | 'list'
    | 'keyed_int'
    | 'json';

export type SettingField = {
    key: string;
    label: string;
    type: SettingFieldType;
    unit: string | null;
    help: string | null;
    min: number | null;
    max: number | null;
    keys: { key: string; label: string }[];
    value: unknown;
};

export type SettingGroup = {
    key: string;
    label: string;
    fields: SettingField[];
};
