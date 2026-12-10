import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { ReturnCase } from '@/types/returns';

export const returnDate = (value: string) =>
    new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));

export function ReturnDetails({
    item,
    children,
}: {
    item: ReturnCase;
    children?: ReactNode;
}) {
    const page = usePage();
    const flash = page.props.flash as { success?: string } | undefined;
    return (
        <>
            <h1 className="text-2xl font-medium break-words">
                {item.return_number}
            </h1>
            <p
                role="status"
                className="rounded-xl border bg-primary/5 p-4 font-medium text-primary"
            >
                {item.status_label}
            </p>
            {flash?.success && (
                <p role="status" className="text-sm">
                    {flash.success}
                </p>
            )}
            {Object.values(page.props.errors ?? {}).map((error, index) => (
                <p
                    role="alert"
                    key={index}
                    className="text-sm text-destructive"
                >
                    {error}
                </p>
            ))}
            {children}
            <section className="space-y-2 rounded-2xl border bg-card p-4 shadow-card">
                <h2 className="font-semibold">Pengajuan</h2>
                <p className="text-sm break-words whitespace-pre-wrap">
                    {item.reason}
                </p>
                <p className="text-sm">
                    Permintaan:{' '}
                    {item.requested_resolution === 'replacement'
                        ? 'Barang pengganti'
                        : 'Refund'}
                </p>
                {item.resolution && (
                    <p className="text-sm">
                        Keputusan:{' '}
                        {item.resolution === 'replacement'
                            ? 'Barang pengganti'
                            : item.resolution === 'refund'
                              ? 'Refund'
                              : 'Ditolak'}
                        {item.requires_physical_return === true
                            ? ' · Perlu pengiriman balik'
                            : item.requires_physical_return === false
                              ? ' · Tanpa pengiriman balik'
                              : ''}
                    </p>
                )}
                {item.items.map((line) => (
                    <div key={line.id} className="text-sm break-words">
                        <p>
                            {line.name} · {line.sku} · {line.quantity} pcs
                        </p>
                        {line.inspection && (
                            <div className="mt-1 space-y-1 border-l-2 pl-3 text-muted-foreground">
                                <p>Inspeksi: {line.inspection.result_label}</p>
                                <p>
                                    {line.inspection.restocked
                                        ? 'Stok sudah ditambahkan'
                                        : line.inspection.restock_pending
                                          ? 'Restock menunggu pemrosesan'
                                          : 'Tanpa restock'}
                                </p>
                                {line.inspection.notes && (
                                    <p className="whitespace-pre-wrap">
                                        {line.inspection.notes}
                                    </p>
                                )}
                                {line.inspection.movement_reference && (
                                    <p>
                                        Referensi movement:{' '}
                                        {line.inspection.movement_reference}
                                    </p>
                                )}
                            </div>
                        )}
                    </div>
                ))}
                {item.decision_reason && (
                    <p className="text-sm break-words whitespace-pre-wrap">
                        Catatan toko: {item.decision_reason}
                    </p>
                )}
                {item.response_due_at && (
                    <p className="text-sm">
                        Batas melengkapi informasi:{' '}
                        {returnDate(item.response_due_at)} WIB
                    </p>
                )}
                {item.ship_back_due_at && (
                    <p className="text-sm">
                        Batas kirim balik: {returnDate(item.ship_back_due_at)}{' '}
                        WIB
                    </p>
                )}
                {item.return_awb && (
                    <p className="text-sm break-words">
                        Resi kirim balik: {item.return_awb}
                    </p>
                )}
            </section>
            {item.replacements.length > 0 && (
                <section className="space-y-2 rounded-2xl border bg-card p-4 shadow-card">
                    <h2 className="font-semibold">Barang pengganti</h2>
                    {item.replacements.map((replacement) => (
                        <div
                            key={replacement.replacement_number}
                            className="space-y-1 border-b pb-2 text-sm last:border-0"
                        >
                            <p className="font-medium break-words">
                                {replacement.replacement_number} ·{' '}
                                {replacement.status_label}
                            </p>
                            {replacement.order_number && (
                                <p>
                                    Order pengganti: {replacement.order_number}
                                </p>
                            )}
                            {replacement.shipment_reference && (
                                <p className="break-words">
                                    Shipment: {replacement.shipment_reference}
                                </p>
                            )}
                            {replacement.movement_reference && (
                                <p>
                                    Movement stok:{' '}
                                    {replacement.movement_reference}
                                </p>
                            )}
                        </div>
                    ))}
                </section>
            )}
            <section className="space-y-3 rounded-2xl border bg-card p-4 shadow-card">
                <h2 className="font-semibold">Bukti privat</h2>
                <div className="grid grid-cols-2 gap-3">
                    {item.evidence.map((evidence, index) =>
                        evidence.url ? (
                            <a
                                key={evidence.id}
                                href={evidence.url}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <img
                                    src={evidence.url}
                                    alt={`Foto bukti retur ${index + 1}`}
                                    className="aspect-square w-full rounded-lg object-cover"
                                />
                            </a>
                        ) : (
                            <p key={evidence.id} className="text-sm">
                                Bukti tersimpan privat. Akses tautan belum
                                dikonfigurasi.
                            </p>
                        ),
                    )}
                </div>
                <p className="text-xs text-muted-foreground">
                    Tautan bukti berumur pendek dan tetap memerlukan izin akun.
                    Muat ulang halaman untuk memperbarui tautan.
                </p>
            </section>
            <section className="rounded-2xl border bg-card p-4 shadow-card">
                <h2 className="mb-3 font-semibold">Perjalanan retur</h2>
                <ol className="space-y-3">
                    {item.history.map((entry, index) => (
                        <li
                            key={index}
                            className="border-l-2 border-primary pl-3 text-sm"
                        >
                            <p>{entry.status_label}</p>
                            <p className="text-xs text-muted-foreground">
                                {returnDate(entry.occurred_at)} WIB
                            </p>
                            {entry.reason && (
                                <p className="break-words whitespace-pre-wrap">
                                    {entry.reason}
                                </p>
                            )}
                        </li>
                    ))}
                </ol>
            </section>
        </>
    );
}
