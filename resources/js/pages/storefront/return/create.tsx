import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ReturnFormOrder } from '@/types/returns';

export default function CreateReturn({
    order,
    requirements,
}: {
    order: ReturnFormOrder;
    requirements: { min_photos: number; max_files: number; max_mb: number };
}) {
    const page = usePage();
    const form = useForm({
        items: order.items.map((item) => ({
            order_item_id: item.id,
            quantity: 1,
            selected: false,
        })),
        reason_code: 'defective',
        reason: '',
        requested_resolution: 'replacement',
        photos: [] as File[],
    });
    const expiry = new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(order.window_expires_at));
    return (
        <>
            <Head title="Ajukan retur" />
            <div className="mx-auto max-w-2xl space-y-4">
                <Link
                    href={`/orders/${order.order_number}`}
                    className="text-sm underline"
                >
                    Kembali ke pesanan
                </Link>
                <h1 className="text-3xl font-medium">Ajukan retur</h1>
                <p className="text-sm break-words text-muted-foreground">
                    {order.order_number} · Batas pengajuan {expiry} WIB
                </p>
                {Object.keys(page.props.errors ?? {}).length > 0 && (
                    <div
                        role="alert"
                        className="rounded-xl border border-destructive p-4 text-sm text-destructive"
                    >
                        {Object.values(page.props.errors).map(
                            (error, index) => (
                                <p key={index}>{error}</p>
                            ),
                        )}
                    </div>
                )}
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.transform((data) => ({
                            ...data,
                            items: data.items
                                .filter((item) => item.selected)
                                .map(({ order_item_id, quantity }) => ({
                                    order_item_id,
                                    quantity,
                                })),
                        }));
                        form.post(`/orders/${order.order_number}/returns`, {
                            forceFormData: true,
                        });
                    }}
                >
                    <fieldset className="space-y-3 rounded-2xl border bg-card p-4 shadow-card">
                        <legend className="px-1 font-medium">
                            Pilih item & jumlah
                        </legend>
                        {order.items.map((item, index) => (
                            <div
                                key={item.id}
                                className="space-y-2 border-b pb-3 last:border-0"
                            >
                                <label className="flex min-h-11 items-center gap-3 text-sm">
                                    <input
                                        type="checkbox"
                                        className="size-4 accent-primary"
                                        disabled={item.eligible_quantity === 0}
                                        checked={
                                            form.data.items[index].selected
                                        }
                                        onChange={(event) =>
                                            form.setData(
                                                'items',
                                                form.data.items.map(
                                                    (line, position) =>
                                                        position === index
                                                            ? {
                                                                  ...line,
                                                                  selected:
                                                                      event
                                                                          .target
                                                                          .checked,
                                                              }
                                                            : line,
                                                ),
                                            )
                                        }
                                    />
                                    <span className="min-w-0 break-words">
                                        {item.name} · {item.sku}
                                        <span className="block text-muted-foreground">
                                            Sisa yang boleh diretur:{' '}
                                            {item.eligible_quantity}
                                        </span>
                                    </span>
                                </label>
                                {form.data.items[index].selected && (
                                    <div className="grid gap-2">
                                        <Label htmlFor={`quantity-${item.id}`}>
                                            Jumlah {item.sku}
                                        </Label>
                                        <Input
                                            id={`quantity-${item.id}`}
                                            type="number"
                                            inputMode="numeric"
                                            min={1}
                                            max={item.eligible_quantity}
                                            value={
                                                form.data.items[index].quantity
                                            }
                                            required
                                            onChange={(event) =>
                                                form.setData(
                                                    'items',
                                                    form.data.items.map(
                                                        (line, position) =>
                                                            position === index
                                                                ? {
                                                                      ...line,
                                                                      quantity:
                                                                          Number(
                                                                              event
                                                                                  .target
                                                                                  .value,
                                                                          ),
                                                                  }
                                                                : line,
                                                    ),
                                                )
                                            }
                                        />
                                    </div>
                                )}
                            </div>
                        ))}
                    </fieldset>
                    <section className="space-y-3 rounded-2xl border bg-card p-4 shadow-card">
                        <div className="grid gap-2">
                            <Label htmlFor="reason_code">Alasan retur</Label>
                            <select
                                id="reason_code"
                                value={form.data.reason_code}
                                onChange={(event) =>
                                    form.setData(
                                        'reason_code',
                                        event.target.value,
                                    )
                                }
                                className="min-h-11 w-full rounded-md border bg-background px-3"
                            >
                                <option value="defective">Barang cacat</option>
                                <option value="wrong_item">Salah kirim</option>
                                <option value="size">
                                    Ukuran tidak sesuai
                                </option>
                                <option value="changed_mind">
                                    Berubah pikiran
                                </option>
                            </select>
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="reason">Jelaskan masalah</Label>
                            <textarea
                                id="reason"
                                className="min-h-28 w-full rounded-md border bg-background p-3"
                                value={form.data.reason}
                                onChange={(event) =>
                                    form.setData('reason', event.target.value)
                                }
                                maxLength={2000}
                                required
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="resolution">
                                Resolusi yang diminta
                            </Label>
                            <select
                                id="resolution"
                                value={form.data.requested_resolution}
                                onChange={(event) =>
                                    form.setData(
                                        'requested_resolution',
                                        event.target.value,
                                    )
                                }
                                className="min-h-11 w-full rounded-md border bg-background px-3"
                            >
                                <option value="replacement">
                                    Barang pengganti
                                </option>
                                <option value="refund">Refund</option>
                            </select>
                            <p className="text-xs text-muted-foreground">
                                Keputusan akhir mengikuti review toko; pengajuan
                                ini belum menyetujui refund atau restock.
                            </p>
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="photos">Foto bukti</Label>
                            <Input
                                id="photos"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                required={requirements.min_photos > 0}
                                onChange={(event) =>
                                    form.setData(
                                        'photos',
                                        Array.from(event.target.files ?? []),
                                    )
                                }
                            />
                            <p className="text-xs text-muted-foreground">
                                Minimal {requirements.min_photos}, maksimal{' '}
                                {requirements.max_files} foto ·{' '}
                                {requirements.max_mb} MB per foto · disimpan
                                privat.
                            </p>
                        </div>
                    </section>
                    {form.progress && (
                        <p role="status" className="text-sm">
                            Mengunggah {form.progress.percentage}%
                        </p>
                    )}
                    <Button
                        className="min-h-11 w-full"
                        disabled={
                            form.processing ||
                            !form.data.items.some((item) => item.selected)
                        }
                        type="submit"
                    >
                        {form.processing
                            ? 'Mengirim pengajuan…'
                            : 'Kirim pengajuan retur'}
                    </Button>
                </form>
            </div>
        </>
    );
}
