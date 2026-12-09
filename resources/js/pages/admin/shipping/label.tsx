import { Head } from '@inertiajs/react';

interface LabelProps {
    shipment: {
        awb: string;
        courier: string;
        service: string;
        order_number: string;
        customer_name: string;
        customer_phone: string | null;
        shipping_address: Record<string, string | null> | null;
        payment_method: string;
        total: number;
        label_created_at: string | null;
    };
}

export default function ShippingLabelPage({ shipment }: LabelProps) {
    return (
        <div className="min-h-screen bg-white p-6 text-neutral-900">
            <Head title={`Label ${shipment.awb}`} />

            <div className="mx-auto max-w-md space-y-4 rounded-xl border-2 border-neutral-900 p-5">
                <div className="flex items-center justify-between border-b border-neutral-300 pb-3">
                    <div>
                        <p className="text-xs font-semibold tracking-wide text-[#7A1C2E] uppercase">
                            Mecca Store
                        </p>
                        <p className="text-lg font-bold">
                            {shipment.courier} ({shipment.service})
                        </p>
                    </div>
                    <span className="rounded border border-neutral-900 px-2 py-1 text-xs font-bold uppercase">
                        {shipment.payment_method}
                    </span>
                </div>

                <div className="rounded bg-neutral-100 p-3 text-center">
                    <p className="text-xs text-neutral-500">Nomor Resi / AWB</p>
                    <p className="font-mono text-xl font-bold tracking-wider">
                        {shipment.awb}
                    </p>
                    <p className="mt-1 text-xs text-neutral-600">
                        Order: {shipment.order_number}
                    </p>
                </div>

                <div className="space-y-1 text-sm">
                    <p className="text-xs font-semibold text-neutral-500 uppercase">
                        Penerima
                    </p>
                    <p className="font-semibold">{shipment.customer_name}</p>
                    {shipment.customer_phone && (
                        <p>{shipment.customer_phone}</p>
                    )}
                    {shipment.shipping_address && (
                        <p className="text-xs text-neutral-700">
                            {Object.values(shipment.shipping_address)
                                .filter(Boolean)
                                .join(', ')}
                        </p>
                    )}
                </div>
            </div>
        </div>
    );
}
