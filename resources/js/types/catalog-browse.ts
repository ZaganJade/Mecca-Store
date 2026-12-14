export type CatalogSort =
    | 'newest'
    | 'price_asc'
    | 'price_desc'
    | 'name_asc'
    | 'name_desc';

export type CatalogCategory = {
    id: number;
    name: string;
    slug: string;
    products_count: number;
};

export type CatalogProduct = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    category_id: number;
    category_name: string;
    category_slug: string;
    /** Rupiah integer dari server; React hanya memformat (AD-10). */
    price: number;
    image_url: string | null;
    url: string;
};

export type CatalogSortOption = {
    value: CatalogSort;
    label: string;
};

export type CatalogFilters = {
    q: string | null;
    category: string | null;
    sort: CatalogSort;
    size: string | null;
    color: string | null;
    min_price: number | null;
    max_price: number | null;
};

export type CatalogPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    has_previous: boolean;
    has_next: boolean;
};

export type CatalogPageProps = {
    categories: CatalogCategory[];
    products: CatalogProduct[];
    filters: CatalogFilters;
    attribute_options: { sizes: string[]; colors: string[] };
    saved_criteria: Record<string, string | number> | null;
    sort_options: CatalogSortOption[];
    pagination: CatalogPagination;
};
