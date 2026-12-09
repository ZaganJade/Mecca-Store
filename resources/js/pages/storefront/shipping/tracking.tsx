import { Head } from '@inertiajs/react';
import type { CustomerTrackingPageProps } from '@/types/shipping';

function formatDateTime(iso: string): string {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(iso));
}

export default function CustomerTrackingPage({
    tracking,
}: CustomerTrackingPageProps) {
    return (
        <div className="min-h-screen bg-neutral-50 px-4 py-6 text-neutral-900">
            <Head title={`Lacak Pesanan ${tracking.order_number}`} />

            <main className="mx-auto max-w-2xl space-y-5">
                <header className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <p className="text-xs font-semibold tracking-wide text-[#7A1C2E] uppercase">
                        Pelacakan Pengiriman
                    </p>
                    <h1 className="mt-1 text-xl font-bold text-neutral-900">
                        Pesanan {tracking.order_number}
                    </h1>
                    <p className="mt-2 inline-flex rounded-full bg-[#7A1C2E]/10 px-3 py-1 text-xs font-semibold text-[#7A1C2E]">
                        {tracking.status_label}
                    </p>
                    <p className="mt-2 text-sm text-neutral-600">
                        {tracking.status_description}
                    </p>
                </header>

                {tracking.shipment ? (
                    <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <h2 className="text-sm font-semibold text-neutral-900">
                            Informasi Kurir
                        </h2>
                        <dl className="mt-3 grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt className="text-xs text-neutral-500">
                                    Ekspedisi
                                </dt>
                                <dd className="font-medium">
                                    {tracking.shipment.courier} (
                                    {tracking.shipment.service})
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-neutral-500">
                                    Nomor Resi (AWB)
                                </dt>
                                <dd className="font-mono font-semibold">
                                    {tracking.shipment.awb ?? 'Belum tersedia'}
                                </dd>
                            </div>
                            <div className="col-span-2">
                                <dt className="text-xs text-neutral-500">
                                    Status Pengiriman
                                </dt>
                                <dd className="font-medium text-neutral-900">
                                    {tracking.shipment.status_label}
                                </dd>
                            </div>
                        </dl>
                    </section>
                ) : (
                    <section className="rounded-xl border border-dashed border-neutral-300 bg-white p-6 text-center text-sm text-neutral-500">
                        Pesanan Anda belum diserahkan ke kurir. Nomor resi akan
                        muncul setelah paket selesai dikemas.
                    </section>
                )}

                <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <h2 className="text-sm font-semibold text-neutral-900">
                        Riwayat Perjalanan Paket
                    </h2>

                    {tracking.timeline.length === 0 ? (
                        <p className="mt-3 text-sm text-neutral-500">
                            Belum ada pembaruan lokasi dari kurir.
                        </p>
                    ) : (
                        <ol className="mt-4 space-y-4 border-l-2 border-[#7A1C2E]/30 pl-4">
                            {tracking.timeline.map((item) => (
                                <li key={item.id} className="relative">
                                    <span
                                        aria-hidden="true"
                                        className="absolute top-1.5 -left-[21px] h-2.5 w-2.5 rounded-full bg-[#7A1C2E]"
                                    />
                                    <p className="text-xs font-medium text-neutral-500">
                                        {formatDateTime(item.occurred_at)} WIB
                                    </p>
                                    <p className="text-sm font-semibold text-neutral-900">
                                        {item.status_label}
                                    </p>
                                    <p className="text-sm text-neutral-600">
                                        {item.description}
                                    </p>
                                    {item.location && (
                                        <p className="mt-0.5 text-xs text-neutral-500">
                                            Lokasi: {item.location}
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ol>
                    )}
                </section>
            </main>
        </div>
    );
}
