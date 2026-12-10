import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ShieldAlert, Tag } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import type { PriceListShowProps } from '@/types/pricing';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

export default function PriceListShow({
    sku,
    agent_levels,
    agent_summary,
    floors,
    history,
    pending_approvals,
}: PriceListShowProps) {
    const today = new Date().toLocaleDateString('en-CA', {
        timeZone: 'Asia/Jakarta',
    });

    const form = useForm({
        channel: 'retail' as 'retail' | 'agent',
        agent_level_code: agent_levels[0]?.code ?? '',
        price: String(sku.effective_retail_price),
        effective_from: today,
        notes: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/admin/pricing/prices/${sku.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={`Price List ${sku.sku}`} />

            <div className="mx-auto max-w-4xl space-y-5">
                <Link
                    href="/admin/pricing/prices"
                    className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    Semua Price List
                </Link>

                <div className="space-y-1">
                    <h1 className="text-2xl font-medium md:text-3xl">
                        {sku.product_name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {sku.sku} · Retail aktif{' '}
                        {rupiah.format(sku.effective_retail_price)} · HPP aktif{' '}
                        {sku.hpp !== null
                            ? rupiah.format(sku.hpp)
                            : 'belum ada'}
                    </p>
                </div>

                {agent_summary.length > 0 && (
                    <div className="grid gap-3 sm:grid-cols-2">
                        {agent_summary.map((item) => (
                            <div
                                key={item.level_code}
                                className="rounded-2xl border bg-card p-3 text-sm shadow-card"
                            >
                                <p className="text-xs text-muted-foreground">
                                    Harga agen {item.level_label}
                                </p>
                                <p className="text-base font-semibold">
                                    {rupiah.format(item.price)}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {item.is_override
                                        ? 'Override per SKU dari price list'
                                        : 'Default diskon level dari harga retail aktif'}
                                </p>
                            </div>
                        ))}
                    </div>
                )}

                {pending_approvals.length > 0 && (
                    <Alert variant="destructive">
                        <ShieldAlert aria-hidden />
                        <AlertTitle>
                            Ada usulan harga menunggu approval owner
                        </AlertTitle>
                        <AlertDescription>
                            <ul className="list-inside list-disc space-y-1">
                                {pending_approvals.map((item) => (
                                    <li key={item.id}>
                                        {item.channel_label}
                                        {item.agent_level_code
                                            ? ` (${item.agent_level_code})`
                                            : ''}
                                        : {rupiah.format(item.proposed_price)} (
                                        {item.margin_percent} &lt; floor{' '}
                                        {item.floor_margin_percent}) —{' '}
                                        <Link
                                            href="/admin/pricing/simulator"
                                            className="underline"
                                        >
                                            Putuskan di Pricing Simulator
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </AlertDescription>
                    </Alert>
                )}

                <div className="grid gap-4 lg:grid-cols-2">
                    <form
                        onSubmit={submit}
                        className="space-y-4 rounded-2xl border bg-card p-4 shadow-card"
                    >
                        <div className="flex items-center gap-2">
                            <Tag className="size-5 text-primary" aria-hidden />
                            <h2 className="font-semibold">
                                Tetapkan harga baru
                            </h2>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            Setiap entri mereferensikan versi HPP aktif. Floor
                            retail {floors.retail_bps / 100}%, floor agen{' '}
                            {floors.agent_bps / 100}%. Harga di bawah floor akan
                            masuk antrean approval owner dan tidak mengganti
                            harga lama sampai disetujui.
                        </p>

                        <div className="grid gap-1.5">
                            <Label htmlFor="channel">Kanal harga</Label>
                            <select
                                id="channel"
                                className="h-9 rounded-md border bg-background px-2 text-sm"
                                value={form.data.channel}
                                onChange={(e) =>
                                    form.setData(
                                        'channel',
                                        e.target.value as 'retail' | 'agent',
                                    )
                                }
                            >
                                <option value="retail">Retail</option>
                                <option value="agent">Price list agen</option>
                            </select>
                            <InputError message={form.errors.channel} />
                        </div>

                        {form.data.channel === 'agent' && (
                            <div className="grid gap-1.5">
                                <Label htmlFor="agent_level_code">
                                    Level agen
                                </Label>
                                <select
                                    id="agent_level_code"
                                    className="h-9 rounded-md border bg-background px-2 text-sm"
                                    value={form.data.agent_level_code}
                                    onChange={(e) =>
                                        form.setData(
                                            'agent_level_code',
                                            e.target.value,
                                        )
                                    }
                                >
                                    {agent_levels.map((level) => (
                                        <option
                                            key={level.code}
                                            value={level.code}
                                        >
                                            {level.label} (default −
                                            {level.discount_bps / 100}%)
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    message={form.errors.agent_level_code}
                                />
                            </div>
                        )}

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="price">Harga (Rp)</Label>
                                <Input
                                    id="price"
                                    inputMode="numeric"
                                    value={form.data.price}
                                    onChange={(e) =>
                                        form.setData(
                                            'price',
                                            e.target.value.replace(/\D/g, ''),
                                        )
                                    }
                                />
                                <InputError message={form.errors.price} />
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
                                <InputError
                                    message={form.errors.effective_from}
                                />
                            </div>
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="notes">Catatan perubahan</Label>
                            <Input
                                id="notes"
                                value={form.data.notes}
                                onChange={(e) =>
                                    form.setData('notes', e.target.value)
                                }
                                placeholder="Mis. penyesuaian setelah HPP versi baru"
                            />
                            <InputError message={form.errors.notes} />
                        </div>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={form.processing}
                        >
                            {form.processing ? 'Menyimpan…' : 'Terbitkan harga'}
                        </Button>
                    </form>

                    <section className="space-y-3">
                        <h2 className="font-semibold">Riwayat price list</h2>
                        {history.length === 0 ? (
                            <p className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                Belum ada entri price list resmi untuk SKU ini.
                                Checkout masih memakai harga katalog dasar.
                            </p>
                        ) : (
                            history.map((entry) => (
                                <article
                                    key={entry.id}
                                    className="rounded-2xl border bg-card p-4 text-sm shadow-card"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <p className="font-medium">
                                                {entry.channel_label}
                                                {entry.agent_level_code
                                                    ? ` · ${entry.agent_level_code.toUpperCase()}`
                                                    : ''}
                                                {entry.is_effective && (
                                                    <span className="ml-2 rounded-full bg-primary/10 px-2 py-0.5 text-xs text-primary">
                                                        Berlaku
                                                    </span>
                                                )}
                                                {entry.is_future && (
                                                    <span className="ml-2 rounded-full bg-sky-100 px-2 py-0.5 text-xs text-sky-900">
                                                        Terjadwal
                                                    </span>
                                                )}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Efektif {entry.effective_from} ·
                                                {entry.hpp_version_no !== null
                                                    ? ` HPP v${entry.hpp_version_no} (${rupiah.format(entry.hpp_total ?? 0)})`
                                                    : ' Tanpa versi HPP'}
                                            </p>
                                        </div>
                                        <div className="text-right">
                                            <p className="font-semibold">
                                                {rupiah.format(entry.price)}
                                            </p>
                                            {entry.margin_percent !== null && (
                                                <p className="text-xs text-muted-foreground">
                                                    Margin{' '}
                                                    {entry.margin_percent}
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                    {entry.notes && (
                                        <p className="mt-2 text-xs text-muted-foreground">
                                            {entry.notes}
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

PriceListShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
