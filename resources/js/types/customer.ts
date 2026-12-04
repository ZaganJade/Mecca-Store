export type CustomerAddress = {
    id: number;
    label: string;
    recipient_name: string;
    phone: string;
    address_line: string;
    district: string | null;
    city: string;
    province: string;
    postal_code: string;
    is_default: boolean;
};
