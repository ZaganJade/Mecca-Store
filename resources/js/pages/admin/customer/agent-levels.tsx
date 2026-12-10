import { Head, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import type { AgentLevel } from '@/types/customer';

type LevelRow = AgentLevel & { id: number };

function LevelForm({ level }: { level: LevelRow }) {
    const form = useForm({
        label: level.label,
        discount_bps: String(level.discount_bps),
        min_order_qty: String(level.min_order_qty),
        stock_visibility: level.stock_visibility,
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(`/admin/agent-levels/${level.id}`, { preserveScroll: true });
    };

    return (
        <form
            onSubmit={submit}
            className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
            aria-label={`Level ${level.label}`}
        >
            <h2 className="font-semibold">{level.label}</h2>
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="grid gap-1.5">
                    <Label htmlFor={`label-${level.id}`}>Nama level</Label>
                    <Input
                        id={`label-${level.id}`}
                        value={form.data.label}
                        onChange={(e) => form.setData('label', e.target.value)}
                    />
                    <InputError message={errors.label} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor={`discount-${level.id}`}>
                        Diskon dari harga retail (bps)
                    </Label>
                    <Input
                        id={`discount-${level.id}`}
                        inputMode="numeric"
                        value={form.data.discount_bps}
                        onChange={(e) =>
                            form.setData(
                                'discount_bps',
                                e.target.value.replace(/\D/g, ''),
                            )
                        }
                    />
                    <p className="text-xs text-muted-foreground">
                        100 bps = 1%. Contoh 1500 = 15%.
                    </p>
                    <InputError message={errors.discount_bps} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor={`min-${level.id}`}>
                        Minimum order (pcs per order)
                    </Label>
                    <Input
                        id={`min-${level.id}`}
                        inputMode="numeric"
                        value={form.data.min_order_qty}
                        onChange={(e) =>
                            form.setData(
                                'min_order_qty',
                                e.target.value.replace(/\D/g, ''),
                            )
                        }
                    />
                    <InputError message={errors.min_order_qty} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor={`visibility-${level.id}`}>
                        Visibilitas stok
                    </Label>
                    <select
                        id={`visibility-${level.id}`}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                        value={form.data.stock_visibility}
                        onChange={(e) =>
                            form.setData(
                                'stock_visibility',
                                e.target
                                    .value as AgentLevel['stock_visibility'],
                            )
                        }
                    >
                        <option value="status">
                            Status saja (tersedia/menipis/habis)
                        </option>
                        <option value="quantity">Jumlah per SKU</option>
                    </select>
                </div>
            </div>
            <Button type="submit" disabled={form.processing}>
                Simpan level
            </Button>
        </form>
    );
}

export default function AgentLevels({ levels }: { levels: LevelRow[] }) {
    return (
        <>
            <Head title="Level agen" />

            <div className="space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Level agen
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Price list default per level dan minimum order. Berlaku
                        untuk order berikutnya; order lama memakai snapshot.
                    </p>
                </div>
                {levels.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Belum ada level agen. Jalankan seeder level agen.
                    </div>
                ) : (
                    levels.map((level) => (
                        <LevelForm key={level.id} level={level} />
                    ))
                )}
            </div>
        </>
    );
}

AgentLevels.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
