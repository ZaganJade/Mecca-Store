import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import type { HppVersionRow } from '@/types/pricing';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

type ComponentInput = { component: string; amount: string; label: string };

export default function HppShow({
    sku,
    versions,
    current_version_id,
    component_types,
    required_components,
}: {
    sku: {
        id: number;
        sku: string;
        product_name: string;
        price_retail: number;
    };
    versions: HppVersionRow[];
    current_version_id: number | null;
    component_types: { value: string; label: string }[];
    required_components: string[];
}) {
    const latest = versions[0];
    const today = new Date().toLocaleDateString('en-CA', {
        timeZone: 'Asia/Jakarta',
    });

    const form = useForm<{
        effective_from: string;
        notes: string;
        components: ComponentInput[];
    }>({
        effective_from: today,
        notes: '',
        components: latest
            ? latest.components.map((c) => ({
                  component: c.component,
                  amount: String(c.amount),
                  label: c.label,
              }))
            : required_components.map((component) => ({
                  component,
                  amount: '',
                  label: '',
              })),
    });
    const errors = form.errors as Record<string, string | undefined>;

    const used = new Set(form.data.components.map((c) => c.component));
    const missingRequired = required_components.filter((c) => !used.has(c));
    const labelOf = (value: string) =>
        component_types.find((t) => t.value === value)?.label ?? value;

    const update = (index: number, patch: Partial<ComponentInput>) =>
        form.setData(
            'components',
            form.data.components.map((row, i) =>
                i === index ? { ...row, ...patch } : row,
            ),
        );

    const addRow = () => {
        const next = component_types.find((t) => !used.has(t.value));

        if (next) {
            form.setData('components', [
                ...form.data.components,
                { component: next.value, amount: '', label: '' },
            ]);
        }
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/admin/hpp/${sku.id}/versions`, { preserveScroll: true });
    };

    return (
        <>
            <Head title={`HPP ${sku.sku}`} />

            <div className="space-y-4">
                <Link
                    href="/admin/hpp"
                    className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    Semua SKU
                </Link>

                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        {sku.product_name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {sku.sku} · Harga retail{' '}
                        {rupiah.format(sku.price_retail)}
                    </p>
                </div>

                <div className="grid gap-4 *:min-w-0 lg:grid-cols-2">
                    <form
                        onSubmit={submit}
                        className="space-y-4 rounded-2xl border bg-card p-4 shadow-card"
                    >
                        <div>
                            <h2 className="font-semibold">
                                Terbitkan versi HPP baru
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                Versi lama tidak berubah. Order yang sudah ada
                                tetap memakai HPP saat order dibuat.
                            </p>
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="effective_from">
                                Berlaku mulai
                            </Label>
                            <Input
                                id="effective_from"
                                type="date"
                                min={today}
                                value={form.data.effective_from}
                                onChange={(e) =>
                                    form.setData(
                                        'effective_from',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError message={errors.effective_from} />
                        </div>

                        <fieldset className="space-y-2">
                            <legend className="text-sm font-medium">
                                Komponen biaya per unit (Rp)
                            </legend>
                            {form.data.components.map((row, index) => (
                                <div
                                    key={index}
                                    className="flex items-start gap-2"
                                >
                                    <select
                                        aria-label="Jenis komponen"
                                        className="h-9 flex-1 rounded-md border bg-background px-2 text-sm"
                                        value={row.component}
                                        onChange={(e) =>
                                            update(index, {
                                                component: e.target.value,
                                            })
                                        }
                                    >
                                        {component_types.map((type) => (
                                            <option
                                                key={type.value}
                                                value={type.value}
                                            >
                                                {type.label}
                                            </option>
                                        ))}
                                    </select>
                                    <div className="w-32">
                                        <Input
                                            aria-label={`Nominal ${labelOf(row.component)}`}
                                            inputMode="numeric"
                                            value={row.amount}
                                            onChange={(e) =>
                                                update(index, {
                                                    amount: e.target.value.replace(
                                                        /\D/g,
                                                        '',
                                                    ),
                                                })
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors[
                                                    `components.${index}.amount`
                                                ] ??
                                                errors[
                                                    `components.${index}.component`
                                                ]
                                            }
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Hapus ${labelOf(row.component)}`}
                                        onClick={() =>
                                            form.setData(
                                                'components',
                                                form.data.components.filter(
                                                    (_, i) => i !== index,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                </div>
                            ))}
                            <InputError message={errors.components} />
                            {used.size < component_types.length && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={addRow}
                                >
                                    <Plus className="size-4" aria-hidden />
                                    Tambah komponen
                                </Button>
                            )}
                        </fieldset>

                        {missingRequired.length > 0 && (
                            <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                                Komponen wajib belum diisi:{' '}
                                {missingRequired.map(labelOf).join(', ')}. Versi
                                akan ditandai HPP incomplete.
                            </p>
                        )}

                        <div className="grid gap-1.5">
                            <Label htmlFor="notes">Catatan (opsional)</Label>
                            <Input
                                id="notes"
                                value={form.data.notes}
                                onChange={(e) =>
                                    form.setData('notes', e.target.value)
                                }
                            />
                        </div>

                        <Button type="submit" disabled={form.processing}>
                            {form.processing
                                ? 'Menerbitkan…'
                                : 'Terbitkan versi'}
                        </Button>
                    </form>

                    <section className="space-y-3">
                        <h2 className="font-semibold">Riwayat versi</h2>
                        {versions.length === 0 ? (
                            <p className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                Belum ada versi HPP untuk SKU ini.
                            </p>
                        ) : (
                            versions.map((version) => (
                                <article
                                    key={version.id}
                                    className="rounded-2xl border bg-card p-4 text-sm shadow-card"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <p className="font-medium">
                                                Versi {version.version_no}
                                                {version.id ===
                                                    current_version_id && (
                                                    <span className="ml-2 rounded-full bg-primary/10 px-2 py-0.5 text-xs text-primary">
                                                        Berlaku
                                                    </span>
                                                )}
                                                {version.is_future && (
                                                    <span className="ml-2 rounded-full bg-sky-100 px-2 py-0.5 text-xs text-sky-900">
                                                        Terjadwal
                                                    </span>
                                                )}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Efektif {version.effective_from}
                                            </p>
                                        </div>
                                        <div className="text-right">
                                            <p className="font-semibold">
                                                {rupiah.format(version.total)}
                                            </p>
                                            {!version.is_complete && (
                                                <p className="text-xs text-amber-700">
                                                    HPP incomplete
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                    <ul className="mt-2 space-y-1 text-muted-foreground">
                                        {version.components.map((c) => (
                                            <li
                                                key={c.component}
                                                className="flex justify-between"
                                            >
                                                <span>{c.label}</span>
                                                <span>
                                                    {rupiah.format(c.amount)}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                    {version.notes && (
                                        <p className="mt-2 text-xs">
                                            {version.notes}
                                        </p>
                                    )}
                                </article>
                            ))
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}

HppShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
