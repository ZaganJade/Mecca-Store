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
