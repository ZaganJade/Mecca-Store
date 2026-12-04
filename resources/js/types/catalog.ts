export type CatalogStatus = 'active' | 'inactive';

export type CategoryStatusOption = {
    value: CatalogStatus;
    label: string;
};

export type Category = {
    id: number;
    name: string;
    slug: string;
    status: CatalogStatus;
    status_label: string;
    sort_order: number;
    products_count?: number;
};

export type CategoryOption = {
    id: number;
    name: string;
};

export type Product = {
    id: number;
    category_id: number;
    category_name?: string;
    name: string;
    slug: string;
    description: string | null;
    status: CatalogStatus;
    status_label: string;
};

export type ProductVariant = {
    id: number;
    product_id: number;
    sku: string;
    size: string | null;
    color: string | null;
    weight_gram: number;
    price_retail: number;
    status: CatalogStatus;
    status_label: string;
};

export type ProductMedia = {
    id: number;
    product_id: number;
    path: string;
    url: string;
    alt_text: string | null;
    sort_order: number;
};
