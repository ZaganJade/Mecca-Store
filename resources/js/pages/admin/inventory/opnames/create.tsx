import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { OpnameBalanceOption } from '@/types/inventory';

const number = new Intl.NumberFormat('id-ID');

export default function StockOpnameCreate({
    balances,
}: {
    balances: OpnameBalanceOption[];
}) {
    const form = useForm<{ notes: string; counts: Record<string, string> }>({
        notes: '',
        counts: {},
    });
    const errors = form.errors as Record<string, string | undefined>;

    const counted = (variantId: number) => form.data.counts[variantId] ?? '';

    const setCount = (variantId: number, value: string) => {
        form.setData('counts', {
            ...form.data.counts,
            [variantId]: value,
        });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        // Kirim hanya baris yang benar-benar diisi supaya form ringkas.
        form.transform((data) => ({
            notes: data.notes,
            counts: Object.fromEntries(
                Object.entries(data.counts).filter(([, value]) => value !== ''),
            ),
        }));
        form.post('/admin/inventory/opnames');
    };

    return (
        <>
            <Head title="Buat stock opname" />

            <div className="mx-auto w-full max-w-2xl space-y-4 p-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Buat stock opname
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Isi stok fisik hasil hitung. Selisih dihitung terhadap
                        saldo sistem saat opname diajukan.
                    </p>
                </div>

                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="notes">Catatan (opsional)</Label>
                        <Input
                            id="notes"
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                            placeholder="Misal: opname bulanan gudang utama"
                        />
                        {errors.notes && (
                            <p className="text-sm text-destructive">
                                {errors.notes}
                            </p>
                        )}
                    </div>

                    {balances.length === 0 ? (
                        <div className="rounded-2xl border bg-card p-8 text-center shadow-card">
                            <p className="font-medium">
                                Belum ada SKU bersaldo
                            </p>
                            <p className="text-sm text-muted-foreground">
                                Catat stok masuk dulu lewat movement sebelum
                                melakukan opname.
                            </p>
                        </div>
                    ) : (
                        <ul className="space-y-2">
                            {balances.map((balance) => (
                                <li
                                    key={balance.variant_id}
                                    className="flex flex-wrap items-center gap-3 rounded-2xl border bg-card p-3 shadow-card"
                                >
                                    <div className="min-w-0 flex-1 basis-40">
                                        <p className="truncate font-medium">
                                            {balance.product_name ??
                                                'Tanpa nama'}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {balance.sku ?? '-'} · sistem{' '}
                                            {number.format(balance.on_hand)}
                                        </p>
                                    </div>
                                    <div className="grid gap-1">
                                        <Label
                                            htmlFor={`count-${balance.variant_id}`}
                                            className="text-xs text-muted-foreground"
                                        >
                                            Stok fisik
                                        </Label>
                                        <Input
                                            id={`count-${balance.variant_id}`}
                                            inputMode="numeric"
                                            className="w-24"
                                            value={counted(balance.variant_id)}
                                            onChange={(e) =>
                                                setCount(
                                                    balance.variant_id,
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="0"
                                        />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}

                    {errors.counts && (
                        <p className="text-sm text-destructive">
                            {errors.counts}
                        </p>
                    )}

                    <div className="flex gap-2">
                        <Button
                            type="submit"
                            disabled={form.processing || balances.length === 0}
                        >
                            Simpan draf
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
