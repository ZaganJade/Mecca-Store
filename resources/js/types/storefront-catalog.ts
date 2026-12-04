export type StorefrontVariant = {
    id: number;
    sku: string;
    size: string | null;
    color: string | null;
    weight_gram: number;
    price: number;
    available: number;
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
