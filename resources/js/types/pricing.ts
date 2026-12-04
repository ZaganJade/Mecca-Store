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
