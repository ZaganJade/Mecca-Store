export type StockBalance = {
    id: number;
    sku: string | null;
    product_name: string | null;
    on_hand: number;
    reserved: number;
    available: number;
};
