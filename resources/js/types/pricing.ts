export type HppSkuRow = {
    id: number;
    sku: string;
    product_name: string;
    variant_label: string;
    price_retail: number;
    hpp: number | null;
    is_complete: boolean;
};

export type HppComponentRow = {
    component: string;
    label: string;
    amount: number;
};

export type HppVersionRow = {
    id: number;
    version_no: number;
    effective_from: string;
    is_future: boolean;
    total: number;
    is_complete: boolean;
    notes: string | null;
    components: HppComponentRow[];
};

export type PricingSimulationResult = {
    sku_id: number;
    channel: 'retail' | 'agent';
    channel_label: string;
    hpp_version_id: number | null;
    hpp: number | null;
    hpp_complete: boolean;
    simulated_price: number;
    input_markup_bps: number | null;
    profit_per_unit: number | null;
    margin_bps: number | null;
    margin_percent: string | null;
    floor_margin_bps: number;
    floor_margin_percent: string;
    below_floor: boolean;
    requires_approval: boolean;
    minimum_floor_price: number | null;
    warnings: string[];
};

export type PriceApprovalRow = {
    id: number;
    approval_type: string;
    sku_id: number;
    sku: string;
    product_name: string;
    channel: 'retail' | 'agent';
    channel_label: string;
    hpp_snapshot: number | null;
    current_price: number | null;
    proposed_price: number;
    margin_bps: number;
    margin_percent: string;
    floor_margin_bps: number;
    floor_margin_percent: string;
    status: 'pending' | 'approved' | 'rejected';
    status_label: string;
    reason: string;
    decision_reason: string | null;
    requested_by_name: string;
    decided_by_name: string | null;
    created_at: string;
    decided_at: string | null;
};

export type PricingSimulatorPageProps = {
    skus: HppSkuRow[];
    filters: {
        variant_id: number | null;
        channel: 'retail' | 'agent';
        mode: 'price' | 'markup';
        price: number | null;
        markup_bps: number | null;
    };
    floors: {
        retail_bps: number;
        agent_bps: number;
    };
    simulation: PricingSimulationResult | null;
    simulation_error: string | null;
    approvals: PriceApprovalRow[];
};

export type AgentLevelOption = {
    code: string;
    label: string;
    discount_bps: number;
};

export type AgentPriceSummary = {
    level_code: string;
    level_label: string;
    price: number;
    is_override: boolean;
    hpp_version_id: number | null;
};

export type PriceListSkuRow = {
    id: number;
    sku: string;
    product_name: string;
    variant_label: string;
    hpp: number | null;
    hpp_complete: boolean;
    retail_price: number;
    retail_from_price_list: boolean;
    retail_margin_bps: number | null;
    agent_prices: AgentPriceSummary[];
};

export type PriceListHistoryRow = {
    id: number;
    channel: 'retail' | 'agent';
    channel_label: string;
    agent_level_code: string | null;
    price: number;
    margin_bps: number | null;
    margin_percent: string | null;
    hpp_version_id: number | null;
    hpp_version_no: number | null;
    hpp_total: number | null;
    effective_from: string;
    is_effective: boolean;
    is_future: boolean;
    notes: string | null;
    author_name: string;
    price_approval_id: number | null;
};

export type PriceListShowProps = {
    sku: {
        id: number;
        sku: string;
        product_name: string;
        catalog_price_retail: number;
        effective_retail_price: number;
        hpp: number | null;
        hpp_version_id: number | null;
        hpp_complete: boolean;
    };
    agent_levels: AgentLevelOption[];
    agent_summary: AgentPriceSummary[];
    floors: {
        retail_bps: number;
        agent_bps: number;
    };
    history: PriceListHistoryRow[];
    pending_approvals: {
        id: number;
        channel: 'retail' | 'agent';
        channel_label: string;
        agent_level_code: string | null;
        proposed_price: number;
        margin_bps: number;
        margin_percent: string;
        floor_margin_bps: number;
        floor_margin_percent: string;
        effective_from: string | null;
        reason: string;
    }[];
};
