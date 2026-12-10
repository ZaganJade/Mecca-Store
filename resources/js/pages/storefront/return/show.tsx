import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { ReturnConfirmation } from '@/components/returns/return-confirmation';
import { ReturnDetails } from '@/components/returns/return-details';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ReturnCase } from '@/types/returns';

export default function ShowReturn({
    return_case: item,
}: {
    return_case: ReturnCase;
}) {
    const reply = useForm({ reason: '', photos: [] as File[] });
    const ship = useForm({ confirmed: true, awb: '' });
    const cancel = useForm({ confirmed: true });
    const [confirmation, setConfirmation] = useState<'ship' | 'cancel' | null>(
        null,
    );
    const base = `/returns/${item.return_number}`;
    const processing = ship.processing || cancel.processing;

    return (
        <>
            <Head title={`Retur ${item.return_number}`} />
            <div className="mx-auto max-w-2xl space-y-4">
                <Link href="/returns" className="text-sm underline">
                    Semua retur saya
                </Link>
                <ReturnDetails item={item}>
                    {item.actions.reply && (
                        <form
                            className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                            onSubmit={(event) => {
                                event.preventDefault();
                                reply.post(`${base}/reply`, {
                                    forceFormData: true,
                                    onSuccess: () => reply.reset(),
                                });
                            }}
                        >
                            <h2 className="font-semibold">
                                Lengkapi informasi
                            </h2>
                            <p className="text-sm break-words">
                                {item.decision_reason}
                            </p>
                            <Label htmlFor="reply-reason">
                                Penjelasan tambahan
                            </Label>
                            <textarea
                                id="reply-reason"
                                className="min-h-24 w-full rounded-md border bg-background p-3"
                                value={reply.data.reason}
                                onChange={(event) =>
                                    reply.setData('reason', event.target.value)
                                }
                                maxLength={2000}
                            />
                            <Label htmlFor="reply-photos">
                                Foto tambahan (opsional)
                            </Label>
                            <Input
                                id="reply-photos"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                onChange={(event) =>
                                    reply.setData(
                                        'photos',
                                        Array.from(event.target.files ?? []),
                                    )
                                }
                            />
                            <p className="text-xs text-muted-foreground">
                                Maksimal {item.upload_limits.max_files} foto
                                secara keseluruhan · {item.upload_limits.max_mb}{' '}
                                MB per foto. Tambahkan penjelasan atau foto
                                baru.
                            </p>
                            {reply.progress && (
                                <p role="status" className="text-sm">
                                    Mengunggah {reply.progress.percentage}%
                                </p>
                            )}
                            <Button
                                className="min-h-11 w-full"
                                disabled={
                                    reply.processing ||
                                    (!reply.data.reason.trim() &&
                                        reply.data.photos.length === 0)
                                }
                            >
                                {reply.processing
                                    ? 'Mengirim…'
                                    : 'Kirim informasi tambahan'}
                            </Button>
                        </form>
                    )}
                    {item.actions.ship_back && (
                        <form
                            className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                            onSubmit={(event) => {
                                event.preventDefault();
                                setConfirmation('ship');
                            }}
                        >
                            <h2 className="font-semibold">
                                Kirim barang kembali
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Gunakan alamat dan petunjuk pengiriman balik
                                dari toko.
                            </p>
                            <Label htmlFor="return-awb">
                                Resi pengiriman balik
                            </Label>
                            <Input
                                id="return-awb"
                                required
                                maxLength={150}
                                value={ship.data.awb}
                                onChange={(event) =>
                                    ship.setData('awb', event.target.value)
                                }
                            />
                            <Button
                                className="min-h-11 w-full"
                                disabled={processing}
                            >
                                {ship.processing
                                    ? 'Menyimpan…'
                                    : 'Simpan resi kirim balik'}
                            </Button>
                        </form>
                    )}
                    {item.actions.cancel && (
                        <Button
                            type="button"
                            variant="outline"
                            className="min-h-11"
                            disabled={processing}
                            onClick={() => setConfirmation('cancel')}
                        >
                            Batalkan pengajuan
                        </Button>
                    )}
                </ReturnDetails>
                <ReturnConfirmation
                    open={confirmation !== null}
                    onOpenChange={(open) => {
                        if (!open) setConfirmation(null);
                    }}
                    processing={processing}
                    title={
                        confirmation === 'ship'
                            ? 'Simpan resi kirim balik?'
                            : 'Batalkan pengajuan retur?'
                    }
                    summary={
                        confirmation === 'ship'
                            ? `Resi ${ship.data.awb}. Pengajuan tidak bisa dibatalkan setelah dikirim balik.`
                            : 'Pengajuan ini akan berstatus Dibatalkan; tindakan ini tidak bisa diurungkan.'
                    }
                    onConfirm={() => {
                        const options = {
                            preserveScroll: true,
                            onFinish: () => setConfirmation(null),
                        };
                        if (confirmation === 'ship')
                            ship.post(`${base}/ship-back`, options);
                        if (confirmation === 'cancel')
                            cancel.post(`${base}/cancel`, options);
                    }}
                />
            </div>
        </>
    );
}
