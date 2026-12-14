import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

/**
 * Konfirmasi pembatalan dengan alasan wajib (FR-018). Validasi tetap di server.
 */
export function CancelOrderDialog({
    action,
    orderNumber,
    ownerException = false,
    triggerLabel = 'Batalkan order',
}: {
    action: string;
    orderNumber: string;
    ownerException?: boolean;
    triggerLabel?: string;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm<{ reason: string; owner_exception: boolean }>({
        reason: '',
        owner_exception: ownerException,
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(action, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setOpen(false);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" className="w-full sm:w-auto">
                    {triggerLabel}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Batalkan order {orderNumber}?</DialogTitle>
                        <DialogDescription>
                            {ownerException
                                ? 'Order sudah dikirim. Pembatalan ini dicatat sebagai pengecualian owner di activity log.'
                                : 'Stok yang dipesan akan dilepas. Bila order sudah dibayar, dana dikembalikan lewat proses refund.'}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-1.5">
                        <Label htmlFor="cancel-reason">Alasan pembatalan</Label>
                        <textarea
                            id="cancel-reason"
                            rows={3}
                            className="w-full rounded-md border bg-background px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            value={form.data.reason}
                            onChange={(e) =>
                                form.setData('reason', e.target.value)
                            }
                            aria-invalid={Boolean(
                                errors.reason ?? errors.cancel,
                            )}
                            required
                        />
                        <InputError message={errors.reason ?? errors.cancel} />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => setOpen(false)}
                        >
                            Kembali
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={form.processing}
                        >
                            {form.processing ? 'Membatalkan…' : 'Ya, batalkan'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Konfirmasi tahan/lepas order (AKS-06): objek, dampak, dan alasan wajib.
 */
export function HoldOrderDialog({
    action,
    orderNumber,
    release = false,
}: {
    action: string;
    orderNumber: string;
    release?: boolean;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm<{ reason: string }>({ reason: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(action, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setOpen(false);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" className="w-full sm:w-auto">
                    {release ? 'Lepas tahanan' : 'Tahan order'}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>
                            {release
                                ? `Lepas tahanan order ${orderNumber}?`
                                : `Tahan order ${orderNumber}?`}
                        </DialogTitle>
                        <DialogDescription>
                            {release
                                ? 'Order kembali ke status sebelum ditahan dan fulfillment bisa dilanjutkan.'
                                : 'Fulfillment dihentikan sampai tahanan dilepas. Stok tetap direservasi.'}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-1.5">
                        <Label htmlFor="hold-reason">Alasan</Label>
                        <textarea
                            id="hold-reason"
                            rows={3}
                            className="w-full rounded-md border bg-background px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            value={form.data.reason}
                            onChange={(e) =>
                                form.setData('reason', e.target.value)
                            }
                            aria-invalid={Boolean(form.errors.reason)}
                            required
                        />
                        <InputError message={form.errors.reason} />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => setOpen(false)}
                        >
                            Kembali
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing
                                ? 'Menyimpan…'
                                : release
                                  ? 'Ya, lepas tahanan'
                                  : 'Ya, tahan order'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
