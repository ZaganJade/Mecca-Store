export type Campaign = {
    id: number;
    name: string;
    source: string;
    medium: string;
    caption: string | null;
    mode: string;
    campaign_url: string;
    /** Riwayat publikasi otomatis terbaru (Story 16.2); kosong untuk campaign manual. */
    publications: CampaignPublication[];
};

export type CampaignPublication = {
    id: number;
    channel: string;
    status: 'queued' | 'published' | 'failed';
    mode: string | null;
    post_ref: string | null;
    error_code: string | null;
    attempts: number;
    published_at: string | null;
    created_at: string | null;
};

export type VoucherType = 'item' | 'free_shipping';

export type VoucherTargetType = 'product' | 'category';

export type VoucherTarget = {
    target_type: VoucherTargetType;
    target_id: number;
};

export type Voucher = {
    id: number;
    code: string;
    name: string;
    type: VoucherType;
    type_label: string;
    value: number;
    min_spend: number;
    total_quota: number;
    per_user_quota: number;
    starts_at: string;
    ends_at: string;
    starts_at_input: string;
    ends_at_input: string;
    is_active: boolean;
    status: 'active' | 'scheduled' | 'expired' | 'inactive';
    status_label: string;
    targets: VoucherTarget[];
};

export type VoucherOption = {
    id: number;
    name: string;
};

export type VoucherDefaults = {
    per_user_quota: number;
    max_vouchers: {
        item: number;
        free_shipping: number;
    };
};

export type VoucherListProps = {
    vouchers: {
        data: Voucher[];
        prev_page_url: string | null;
        next_page_url: string | null;
        total: number;
    };
    products: VoucherOption[];
    categories: VoucherOption[];
    defaults: VoucherDefaults;
};

export type VoucherEditProps = {
    voucher: Voucher;
    products: VoucherOption[];
    categories: VoucherOption[];
    defaults: VoucherDefaults;
};
