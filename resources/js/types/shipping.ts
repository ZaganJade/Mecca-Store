export interface ShipmentSummary {
    id: number;
    courier: string;
    service: string;
    awb: string | null;
    label_url: string | null;
    status: string;
    status_label: string;
    packing_notes: string | null;
    handover_notes: string | null;
    failure_reason: string | null;
    packed_at: string | null;
    label_created_at: string | null;
    handed_over_at: string | null;
    delivered_at: string | null;
    failed_at: string | null;
}

export interface FulfillmentOrderItem {
    id: number;
    order_number: string;
    customer_name: string;
    customer_email: string;
    customer_phone: string | null;
    payment_method: 'online' | 'cod';
    payment_status: string | null;
    status: string;
    status_label: string;
    can_cancel_regular: boolean;
    total: number;
    shipping_fee: number;
    placed_at: string;
    shipment: ShipmentSummary | null;
}

export interface FulfillmentPageProps {
    orders: FulfillmentOrderItem[];
    pagination: {
        current_page: number;
        last_page: number;
        previous_url: string | null;
        next_url: string | null;
    };
    filters: {
        status: string;
    };
    summary: {
        confirmed: number;
        processing: number;
        packed: number;
        shipped: number;
        delivery_failed: number;
    };
}

export interface TrackingTimelineEntry {
    id: number;
    status: string;
    status_label: string;
    description: string;
    location: string | null;
    occurred_at: string;
}

export interface CustomerTrackingPageProps {
    tracking: {
        order_number: string;
        customer_name: string;
        payment_method: 'online' | 'cod';
        status: string;
        status_label: string;
        status_description: string;
        placed_at: string;
        shipment: {
            courier: string;
            service: string;
            awb: string | null;
            status: string;
            status_label: string;
            packed_at: string | null;
            handed_over_at: string | null;
            delivered_at: string | null;
        } | null;
        timeline: TrackingTimelineEntry[];
    };
    detail_url: string | null;
    manual_tracking_url: string | null;
}
