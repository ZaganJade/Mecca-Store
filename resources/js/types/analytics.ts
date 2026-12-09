export type Kpi = {
    key: string;
    label: string;
    value: number;
    format: 'rupiah' | 'number';
    change_bps: number | null;
    hint: string | null;
    drill_url: string | null;
};

export type TopProduct = {
    sku: string;
    product_name: string;
    quantity: number;
    revenue: number;
};

export type CampaignSource = {
    source: string;
    orders: number;
    revenue: number;
};

/** Baris laporan sumber campaign (Story 14.3, AC-14.4). */
export type CampaignSourceRow = CampaignSource & {
    revenue_share_bps: number;
    direct_unknown: boolean;
};

/** Permintaan ekspor laporan CSV (FR-041, ReportExportController). */
export type ReportExportStatus =
    | 'queued'
    | 'running'
    | 'completed'
    | 'failed'
    | 'expired';

export type ReportExport = {
    id: number;
    report: string;
    status: ReportExportStatus;
    status_label: string;
    period_from: string;
    period_to: string;
    rows: number;
    failure_reason: string | null;
    requested_at_display: string | null;
    expires_at_display: string | null;
    download_url: string | null;
};
export type MetricDefinition = {
    timezone: string;
    recognition_basis: string;
    shipping_treatment: string;
    refund_treatment: string;
    disclaimer: string;
};
