import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { LowStockBalance } from '@/types/inventory';

const number = new Intl.NumberFormat('id-ID');

function ThresholdForm({
    balance,
    defaultThreshold,
}: {
    balance: LowStockBalance;
    defaultThreshold: number;
}) {
    const [value, setValue] = useState(
        balance.custom_threshold === null
            ? ''
            : String(balance.custom_threshold),
    );
    const [saving, setSaving] = useState(false);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        router.patch(
            `/admin/inventory/${balance.id}/low-stock-threshold`,
            { low_stock_threshold: value === '' ? null : Number(value) },
            {
                preserveScroll: true,
                onStart: () => setSaving(true),
                onFinish: () => setSaving(false),
            },
        );
    };

    return (
        <form onSubmit={submit} className="flex items-center gap-2">
            <label htmlFor={`threshold-${balance.id}`} className="sr-only">
                Ambang {balance.sku}
            </label>
            <Input
                id={`threshold-${balance.id}`}
                type="number"
                min={0}
                max={100000}
                inputMode="numeric"
                value={value}
                placeholder={`Default ${defaultThreshold}`}
                onChange={(event) => setValue(event.target.value)}
                className="h-9 w-28"
            />
            <Button type="submit" size="sm" variant="outline" disabled={saving}>
                {saving ? 'Menyimpan…' : 'Simpan'}
            </Button>
        </form>
    );
}

export default function LowStockIndex({
    balances,
    defaultThreshold,
    filters,
}: {
    balances: LowStockBalance[];
    defaultThreshold: number;
    filters: { all: boolean };
}) {
    const { props } = usePage<{
        flash?: { success?: string };
        errors?: Record<string, string>;
    }>();
    const error = props.errors?.low_stock_threshold;

    return (
        <>
            <Head title="Stok menipis" />

            <div className="space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Stok menipis
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        SKU dengan stok tersedia sama dengan atau di bawah
                        ambang. Ambang default {number.format(defaultThreshold)}{' '}
                        pcs; kosongkan isian untuk kembali ke default.
                    </p>
                    <div className="mt-2 flex flex-wrap gap-2">
                        <Button asChild variant="outline">
                            <Link
                                href="/admin/inventory/low-stock"
                                data={filters.all ? {} : { all: 1 }}
                            >
                                {filters.all
                                    ? 'Hanya stok menipis'
                                    : 'Atur ambang semua SKU'}
                            </Link>
                        </Button>
                        <Button asChild variant="ghost">
                            <Link href="/admin/inventory">Stok per SKU</Link>
                        </Button>
                    </div>
                </div>

                {props.flash?.success && (
                    <div
                        role="status"
                        className="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800"
                    >
                        {props.flash.success}
                    </div>
                )}
                {error && (
                    <div
                        role="alert"
                        className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"
                    >
                        {error}
                    </div>
                )}

                {balances.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Tidak ada SKU yang stoknya menipis.
                    </div>
                ) : (
                    <ul className="divide-y rounded-2xl border bg-card shadow-card">
                        {balances.map((balance) => (
                            <li
                                key={balance.id}
                                className="flex flex-wrap items-center justify-between gap-3 p-4"
                            >
                                <div className="min-w-0">
                                    <p className="font-mono text-sm font-medium">
                                        {balance.sku ?? '-'}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {balance.product_name ?? '-'}
                                    </p>
                                    <p className="mt-1 text-sm">
                                        Tersedia{' '}
                                        <span
                                            className={
                                                balance.is_low
                                                    ? 'font-semibold text-primary'
                                                    : 'font-medium'
                                            }
                                        >
                                            {number.format(balance.available)}
                                        </span>{' '}
                                        / ambang{' '}
                                        {number.format(balance.threshold)}
                                        {balance.available === 0 && (
                                            <span className="ml-2 rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary">
                                                Habis
                                            </span>
                                        )}
                                    </p>
                                </div>
                                <ThresholdForm
                                    key={`${balance.id}-${balance.custom_threshold ?? 'default'}`}
                                    balance={balance}
                                    defaultThreshold={defaultThreshold}
                                />
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
