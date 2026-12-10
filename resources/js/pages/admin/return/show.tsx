import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { ReturnConfirmation } from '@/components/returns/return-confirmation';
import { ReturnDetails } from '@/components/returns/return-details';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ReturnCase } from '@/types/returns';

export default function ReviewReturn({
    return_case: item,
}: {
    return_case: ReturnCase;
}) {
    const form = useForm({
        confirmed: true,
        action: 'approve',
        reason: '',
        resolution: item.requested_resolution,
        requires_physical_return: true,
        deadline: '',
    });
    const receive = useForm({ confirmed: true, reason: '' });
    const replacement = useForm({ confirmed: true });
    const inspection = useForm({
        confirmed: true,
        items: item.items.map((line) => ({
            return_item_id: line.id,
            result: line.inspection?.result ?? '',
            notes: line.inspection?.notes ?? '',
        })),
    });
    const [confirmation, setConfirmation] = useState<
        'decision' | 'receive' | 'inspect' | 'replacement' | null
    >(null);
    const processing =
        form.processing ||
        receive.processing ||
        inspection.processing ||
        replacement.processing;
    const requiresDeadline =
        form.data.action === 'need_information' ||
        (form.data.action === 'approve' && form.data.requires_physical_return);
    const decision =
        form.data.action === 'approve'
            ? `Setujui · ${form.data.resolution === 'refund' ? 'Refund' : 'Barang pengganti'} · ${form.data.requires_physical_return ? 'Perlu kirim balik' : 'Tanpa kirim balik'}`
            : form.data.action === 'reject'
              ? 'Tolak pengajuan'
              : 'Minta informasi tambahan';
    return (
        <>
            <Head title={`Review ${item.return_number}`} />
            <div className="mx-auto max-w-2xl space-y-4">
                <Link href="/admin/returns" className="text-sm underline">
                    Semua retur
                </Link>
                <ReturnDetails item={item}>
                    {item.actions.review && (
                        <form
                            className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                            onSubmit={(event) => {
                                event.preventDefault();
                                setConfirmation('decision');
                            }}
                        >
                            <h2 className="font-semibold">Keputusan review</h2>
                            <div className="grid gap-2">
                                <Label htmlFor="review-action">Tindakan</Label>
                                <select
                                    id="review-action"
                                    className="min-h-11 w-full rounded-md border bg-background px-3"
                                    value={form.data.action}
                                    onChange={(event) =>
                                        form.setData(
                                            'action',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="approve">Setujui</option>
                                    <option value="reject">Tolak</option>
                                    <option value="need_information">
                                        Minta informasi tambahan
                                    </option>
                                </select>
                            </div>
                            {form.data.action === 'approve' && (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="review-resolution">
                                            Resolusi
                                        </Label>
                                        <select
                                            id="review-resolution"
                                            className="min-h-11 w-full rounded-md border bg-background px-3"
                                            value={form.data.resolution}
                                            onChange={(event) =>
                                                form.setData(
                                                    'resolution',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="replacement">
                                                Barang pengganti
                                            </option>
                                            <option value="refund">
                                                Refund
                                            </option>
                                        </select>
                                    </div>
                                    <label className="flex min-h-11 items-center gap-3 text-sm">
                                        <input
                                            type="checkbox"
                                            className="size-4 accent-primary"
                                            checked={
                                                form.data
                                                    .requires_physical_return
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    'requires_physical_return',
                                                    event.target.checked,
                                                )
                                            }
                                        />
                                        Perlu pengiriman balik fisik
                                    </label>
                                    <p className="text-xs text-muted-foreground">
                                        Persetujuan belum menambah stok atau
                                        menyelesaikan refund/replacement.
                                    </p>
                                </>
                            )}
                            {requiresDeadline && (
                                <div className="grid gap-2">
                                    <Label htmlFor="review-deadline">
                                        {form.data.action === 'need_information'
                                            ? 'Batas melengkapi informasi (WIB)'
                                            : 'Batas kirim balik (WIB)'}
                                    </Label>
                                    <Input
                                        id="review-deadline"
                                        type="datetime-local"
                                        value={form.data.deadline}
                                        required
                                        onChange={(event) =>
                                            form.setData(
                                                'deadline',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Tentukan batas waktu secara eksplisit
                                        sesuai keputusan toko.
                                    </p>
                                </div>
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="review-reason">
                                    Alasan / catatan toko
                                    {form.data.action !== 'approve'
                                        ? ' (wajib)'
                                        : ''}
                                </Label>
                                <textarea
                                    id="review-reason"
                                    className="min-h-24 w-full rounded-md border bg-background p-3"
                                    required={form.data.action !== 'approve'}
                                    maxLength={2000}
                                    value={form.data.reason}
                                    onChange={(event) =>
                                        form.setData(
                                            'reason',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <Button
                                className="min-h-11 w-full"
                                disabled={processing}
                            >
                                {form.processing
                                    ? 'Menyimpan…'
                                    : 'Tinjau keputusan'}
                            </Button>
                        </form>
                    )}
                    {item.actions.receive && (
                        <section className="space-y-3 rounded-2xl border bg-card p-4 shadow-card">
                            <h2 className="font-semibold">Penerimaan barang</h2>
                            <p className="text-sm">
                                Pastikan barang kirim balik sudah diterima toko.
                                Stok belum bertambah sebelum inspeksi.
                            </p>
                            <Button
                                className="min-h-11 w-full"
                                disabled={processing}
                                onClick={() => setConfirmation('receive')}
                            >
                                {receive.processing
                                    ? 'Menyimpan…'
                                    : 'Catat barang diterima'}
                            </Button>
                        </section>
                    )}
                    {item.actions.inspect && (
                        <form
                            className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                            onSubmit={(event) => {
                                event.preventDefault();
                                setConfirmation('inspect');
                            }}
                        >
                            <h2 className="font-semibold">
                                Inspeksi barang retur
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Periksa seluruh item. Hanya barang layak yang
                                menambah stok. Hasil yang dicatat tidak dapat
                                ditimpa.
                            </p>
                            {item.items.map((line, index) => (
                                <fieldset
                                    key={line.id}
                                    className="space-y-2 rounded-lg border p-3"
                                >
                                    <legend className="px-1 text-sm font-medium break-words">
                                        {line.sku} · {line.quantity} pcs
                                    </legend>
                                    <Label htmlFor={`inspection-${line.id}`}>
                                        Kondisi {line.sku}
                                    </Label>
                                    <select
                                        id={`inspection-${line.id}`}
                                        required
                                        className="min-h-11 w-full rounded-md border bg-background px-3"
                                        disabled={line.inspection !== null}
                                        value={
                                            inspection.data.items[index].result
                                        }
                                        onChange={(event) =>
                                            inspection.setData(
                                                'items',
                                                inspection.data.items.map(
                                                    (entry, position) =>
                                                        index === position
                                                            ? {
                                                                  ...entry,
                                                                  result: event
                                                                      .target
                                                                      .value,
                                                              }
                                                            : entry,
                                                ),
                                            )
                                        }
                                    >
                                        <option value="">
                                            Pilih hasil pemeriksaan
                                        </option>
                                        <option value="resellable">
                                            Layak direstock
                                        </option>
                                        <option value="not_resellable">
                                            Tidak layak
                                        </option>
                                    </select>
                                    <Label
                                        htmlFor={`inspection-notes-${line.id}`}
                                    >
                                        Catatan pemeriksaan {line.sku}
                                    </Label>
                                    <textarea
                                        id={`inspection-notes-${line.id}`}
                                        className="min-h-20 w-full rounded-md border bg-background p-3 text-sm"
                                        disabled={line.inspection !== null}
                                        maxLength={500}
                                        value={
                                            inspection.data.items[index].notes
                                        }
                                        onChange={(event) =>
                                            inspection.setData(
                                                'items',
                                                inspection.data.items.map(
                                                    (entry, position) =>
                                                        index === position
                                                            ? {
                                                                  ...entry,
                                                                  notes: event
                                                                      .target
                                                                      .value,
                                                              }
                                                            : entry,
                                                ),
                                            )
                                        }
                                    />
                                </fieldset>
                            ))}
                            <Button
                                className="min-h-11 w-full"
                                disabled={processing}
                            >
                                {inspection.processing
                                    ? 'Menyimpan…'
                                    : 'Tinjau hasil inspeksi'}
                            </Button>
                        </form>
                    )}
                    {item.actions.prepare_replacement && (
                        <section className="space-y-3 rounded-2xl border bg-card p-4 shadow-card">
                            <h2 className="font-semibold">
                                Siapkan barang pengganti
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Membuat order pengganti bernilai nol, nomor
                                sendiri, dan reservasi stok. Order ini tidak
                                dihitung sebagai penjualan.
                            </p>
                            <Button
                                className="min-h-11 w-full"
                                disabled={processing}
                                onClick={() => setConfirmation('replacement')}
                            >
                                Buat order pengganti
                            </Button>
                        </section>
                    )}
                    {item.restock_pending && (
                        <p
                            role="status"
                            className="rounded-xl border p-4 text-sm"
                        >
                            Restock sedang diproses. Muat ulang untuk melihat
                            hasil movement; retur belum dapat diselesaikan
                            sebelum restock tercatat.
                        </p>
                    )}
                </ReturnDetails>
                <ReturnConfirmation
                    open={confirmation !== null}
                    onOpenChange={(open) => {
                        if (!open) setConfirmation(null);
                    }}
                    processing={processing}
                    title={
                        confirmation === 'decision'
                            ? 'Konfirmasi keputusan retur?'
                            : confirmation === 'inspect'
                              ? 'Konfirmasi hasil inspeksi?'
                              : confirmation === 'replacement'
                                ? 'Buat order pengganti?'
                                : 'Konfirmasi barang diterima?'
                    }
                    summary={
                        confirmation === 'decision'
                            ? `${decision}${requiresDeadline ? ` · Batas ${form.data.deadline.replace('T', ' ')} WIB` : ''}. ${form.data.reason}`
                            : confirmation === 'inspect'
                              ? item.items
                                    .map(
                                        (line, index) =>
                                            `${line.sku}: ${inspection.data.items[index].result === 'resellable' ? 'Layak direstock' : 'Tidak layak'}`,
                                    )
                                    .join(' · ')
                              : confirmation === 'replacement'
                                ? 'Order pengganti bernilai nol akan dibuat dengan nomor sendiri dan stok direservasi. Tidak masuk omzet.'
                                : 'Barang fisik sudah diterima toko. Belum ada restock.'
                    }
                    onConfirm={() => {
                        const options = {
                            preserveScroll: true,
                            onFinish: () => setConfirmation(null),
                        };
                        if (confirmation === 'decision')
                            form.post(
                                `/admin/returns/${item.return_number}/decision`,
                                options,
                            );
                        if (confirmation === 'receive')
                            receive.post(
                                `/admin/returns/${item.return_number}/receive`,
                                options,
                            );
                        if (confirmation === 'inspect')
                            inspection.post(
                                `/admin/returns/${item.return_number}/inspect`,
                                options,
                            );
                        if (confirmation === 'replacement')
                            replacement.post(
                                `/admin/returns/${item.return_number}/replacement`,
                                options,
                            );
                    }}
                />
            </div>
        </>
    );
}
