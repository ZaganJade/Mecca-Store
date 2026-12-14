export type StorefrontVariant = {
    id: number;
    sku: string;
    size: string | null;
    color: string | null;
    weight_gram: number;
    price: number;
    /** Null bila level agen hanya boleh melihat status stok (PRD §12A). */
    available: number | null;
    stock_status: 'in_stock' | 'low' | 'sold_out';
    sold_out: boolean;
    agent_price?: number;
};

export type StorefrontProduct = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    category: string | null;
    sold_out: boolean;
};

export type StorefrontMedia = {
    id: number;
    url: string;
    alt: string;
};
