import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    Calculator,
    CheckCircle2,
    ShieldAlert,
    XCircle,
} from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import type {
    PriceApprovalRow,
    PricingSimulatorPageProps,
} from '@/types/pricing';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

function ApprovalDecisionCard({ approval }: { approval: PriceApprovalRow }) {
    const decisionForm = useForm({ decision_reason: '' });

    const approve = () => {
        decisionForm.post(`/admin/pricing/approvals/${approval.id}/approve`, {
            preserveScroll: true,
        });
    };

    const reject = () => {
        decisionForm.post(`/admin/pricing/approvals/${approval.id}/reject`, {
            preserveScroll: true,
        });
    };

    const badgeClass =
        approval.status === 'approved'
            ? 'bg-emerald-100 text-emerald-900'
            : approval.status === 'rejected'
              ? 'bg-red-100 text-red-900'
              : 'bg-amber-100 text-amber-900';

    return (
        <article className="space-y-2 rounded-2xl border bg-card p-4 text-sm shadow-card">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <p className="font-medium">
                        {approval.product_name} ({approval.sku})
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {approval.channel_label} · {approval.approval_type} ·{' '}
                        {approval.created_at}
                    </p>
                </div>
                <span
                    className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${badgeClass}`}
                >
                    {approval.status_label}
                </span>
            </div>

            <div className="grid grid-cols-2 gap-2 rounded-lg bg-muted/50 p-3 text-xs sm:grid-cols-4">
                <div>
                    <p className="text-muted-foreground">Harga usulan</p>
                    <p className="font-semibold">
                        {rupiah.format(approval.proposed_price)}
                    </p>
                </div>
                <div>
                    <p className="text-muted-foreground">HPP snapshot</p>
                    <p className="font-semibold">
                        {approval.hpp_snapshot !== null
                            ? rupiah.format(approval.hpp_snapshot)
                            : '—'}
                    </p>
                </div>
                <div>
                    <p className="text-muted-foreground">Margin</p>
                    <p className="font-semibold text-destructive">
                        {approval.margin_percent} ({approval.margin_bps} bps)
                    </p>
                </div>
                <div>
                    <p className="text-muted-foreground">Floor minimum</p>
                    <p className="font-semibold">
                        {approval.floor_margin_percent} (
                        {approval.floor_margin_bps} bps)
                    </p>
                </div>
            </div>

            <p className="text-xs text-muted-foreground">
                Alasan pengajuan: {approval.reason} (oleh{' '}
                {approval.requested_by_name})
            </p>

            {approval.decided_at && (
                <p className="text-xs text-muted-foreground">
                    Keputusan oleh {approval.decided_by_name} pada{' '}
                    {approval.decided_at}
                    {approval.decision_reason
                        ? ` — ${approval.decision_reason}`
                        : ''}
                </p>
            )}

            {approval.status === 'pending' && (
                <div className="space-y-2 border-t pt-3">
                    <div className="grid gap-1">
                        <Label htmlFor={`decision_reason_${approval.id}`}>
                            Catatan keputusan (wajib untuk penolakan)
                        </Label>
                        <Input
                            id={`decision_reason_${approval.id}`}
                            value={decisionForm.data.decision_reason}
                            onChange={(e) =>
                                decisionForm.setData(
                                    'decision_reason',
                                    e.target.value,
                                )
                            }
                            placeholder="Alasan menyetujui atau menolak"
                        />
                        <InputError
                            message={decisionForm.errors.decision_reason}
                        />
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
                            disabled={decisionForm.processing}
                            onClick={approve}
                        >
                            <CheckCircle2 className="size-4" aria-hidden />
                            Setujui
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="destructive"
                            disabled={decisionForm.processing}
                            onClick={reject}
                        >
                            <XCircle className="size-4" aria-hidden />
                            Tolak
                        </Button>
                    </div>
                </div>
            )}
        </article>
    );
}

export default function PricingSimulatorIndex({
    skus,
    filters,
    simulation,
    simulation_error,
    approvals,
}: PricingSimulatorPageProps) {
    const [variantId, setVariantId] = useState<string>(
        filters.variant_id !== null ? String(filters.variant_id) : '',
    );
    const [channel, setChannel] = useState<'retail' | 'agent'>(filters.channel);
    const [mode, setMode] = useState<'price' | 'markup'>(filters.mode);
    const [priceInput, setPriceInput] = useState<string>(
        filters.price !== null
            ? String(filters.price)
            : simulation !== null
              ? String(simulation.simulated_price)
              : '',
    );
    const [markupInput, setMarkupInput] = useState<string>(
        filters.markup_bps !== null ? String(filters.markup_bps) : '5000',
    );
    const [loading, setLoading] = useState(false);

    const approvalForm = useForm({
        product_variant_id: simulation?.sku_id ?? filters.variant_id ?? 0,
        channel: simulation?.channel ?? filters.channel,
        proposed_price: simulation?.simulated_price ?? 0,
        reason: '',
    });

    const runSimulation = (event: FormEvent) => {
        event.preventDefault();
        if (variantId === '') {
            return;
        }

        setLoading(true);
        router.get(
            '/admin/pricing/simulator',
            {
                variant_id: variantId,
                channel,
                mode,
                ...(mode === 'price' && priceInput !== ''
                    ? { price: priceInput }
                    : {}),
                ...(mode === 'markup' && markupInput !== ''
                    ? { markup_bps: markupInput }
                    : {}),
            },
            {
                preserveState: false,
                preserveScroll: true,
                onFinish: () => setLoading(false),
            },
        );
    };

    const submitApproval = (event: FormEvent) => {
        event.preventDefault();
        if (simulation === null) {
            return;
        }

        approvalForm.transform(() => ({
            product_variant_id: simulation.sku_id,
            channel: simulation.channel,
            proposed_price: simulation.simulated_price,
            reason: approvalForm.data.reason,
        }));

        approvalForm.post('/admin/pricing/approvals', {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Pricing Simulator & Margin Guard" />

            <div className="mx-auto max-w-4xl space-y-6">
                <div className="space-y-1">
                    <Link
                        href="/admin/hpp"
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" aria-hidden />
                        Kembali ke HPP per SKU
                    </Link>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Pricing Simulator & Margin Guard
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Simulasikan harga jual atau markup dalam basis poin
                        terhadap versi HPP aktif. Harga di bawah floor margin
                        memerlukan approval owner.
                    </p>
                </div>

                {skus.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Belum ada SKU yang tersedia untuk disimulasikan.
                    </div>
                ) : (
                    <div className="grid gap-4 *:min-w-0 lg:grid-cols-2">
                        <form
                            onSubmit={runSimulation}
                            className="space-y-4 rounded-2xl border bg-card p-4 shadow-card"
                        >
                            <div className="flex items-center gap-2">
                                <Calculator
                                    className="size-5 text-primary"
                                    aria-hidden
                                />
                                <h2 className="font-semibold">
                                    Parameter simulasi
                                </h2>
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="variant_id">Pilih SKU</Label>
                                <select
                                    id="variant_id"
                                    className="h-9 rounded-md border bg-background px-2 text-sm"
                                    value={variantId}
                                    onChange={(e) => {
                                        setVariantId(e.target.value);
                                        const picked = skus.find(
                                            (s) =>
                                                String(s.id) === e.target.value,
                                        );
                                        if (picked) {
                                            setPriceInput(
                                                String(picked.price_retail),
                                            );
                                        }
                                    }}
                                >
                                    {skus.map((sku) => (
                                        <option key={sku.id} value={sku.id}>
                                            {sku.sku} — {sku.product_name} (HPP:{' '}
                                            {sku.hpp !== null
                                                ? rupiah.format(sku.hpp)
                                                : 'belum ada'}
                                            )
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="channel">Kanal harga</Label>
                                    <select
                                        id="channel"
                                        className="h-9 rounded-md border bg-background px-2 text-sm"
                                        value={channel}
                                        onChange={(e) =>
                                            setChannel(
                                                e.target.value as
                                                    | 'retail'
                                                    | 'agent',
                                            )
                                        }
                                    >
                                        <option value="retail">Retail</option>
                                        <option value="agent">Agen</option>
                                    </select>
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="mode">Mode input</Label>
                                    <select
                                        id="mode"
                                        className="h-9 rounded-md border bg-background px-2 text-sm"
                                        value={mode}
                                        onChange={(e) =>
                                            setMode(
                                                e.target.value as
                                                    | 'price'
                                                    | 'markup',
                                            )
                                        }
                                    >
                                        <option value="price">
                                            Harga jual (Rp)
                                        </option>
                                        <option value="markup">
                                            Markup (bps)
                                        </option>
                                    </select>
                                </div>
                            </div>

                            {mode === 'price' ? (
                                <div className="grid gap-1.5">
                                    <Label htmlFor="price">
                                        Harga jual yang dicoba (Rp)
                                    </Label>
                                    <Input
                                        id="price"
                                        inputMode="numeric"
                                        value={priceInput}
                                        onChange={(e) =>
                                            setPriceInput(
                                                e.target.value.replace(
                                                    /\D/g,
                                                    '',
                                                ),
                                            )
                                        }
                                    />
                                </div>
                            ) : (
                                <div className="grid gap-1.5">
                                    <Label htmlFor="markup_bps">
                                        Markup (basis poin, 100 bps = 1%)
                                    </Label>
                                    <Input
                                        id="markup_bps"
                                        inputMode="numeric"
                                        value={markupInput}
                                        onChange={(e) =>
                                            setMarkupInput(
                                                e.target.value.replace(
                                                    /\D/g,
                                                    '',
                                                ),
                                            )
                                        }
                                    />
                                </div>
                            )}

                            <Button
                                type="submit"
                                className="w-full"
                                disabled={loading || variantId === ''}
                            >
                                {loading
                                    ? 'Menghitung di server…'
                                    : 'Hitung simulasi'}
                            </Button>
                        </form>

                        <section className="space-y-4 rounded-2xl border bg-card p-4 shadow-card">
                            <h2 className="font-semibold">
                                Hasil simulasi server
                            </h2>

                            {simulation_error && (
                                <Alert variant="destructive">
                                    <AlertTriangle aria-hidden />
                                    <AlertTitle>
                                        Simulasi tidak dapat dihitung
                                    </AlertTitle>
                                    <AlertDescription>
                                        {simulation_error}
                                    </AlertDescription>
                                </Alert>
                            )}

                            {simulation && (
                                <>
                                    <div className="grid grid-cols-2 gap-3 text-sm">
                                        <div className="rounded-lg bg-muted/50 p-3">
                                            <p className="text-xs text-muted-foreground">
                                                Harga simulasi
                                            </p>
                                            <p className="text-base font-semibold">
                                                {rupiah.format(
                                                    simulation.simulated_price,
                                                )}
                                            </p>
                                        </div>
                                        <div className="rounded-lg bg-muted/50 p-3">
                                            <p className="text-xs text-muted-foreground">
                                                HPP aktif
                                            </p>
                                            <p className="text-base font-semibold">
                                                {simulation.hpp !== null
                                                    ? rupiah.format(
                                                          simulation.hpp,
                                                      )
                                                    : 'Belum ada'}
                                            </p>
                                        </div>
                                        <div className="rounded-lg bg-muted/50 p-3">
                                            <p className="text-xs text-muted-foreground">
                                                Profit per unit
                                            </p>
                                            <p className="text-base font-semibold">
                                                {simulation.profit_per_unit !==
                                                null
                                                    ? rupiah.format(
                                                          simulation.profit_per_unit,
                                                      )
                                                    : '—'}
                                            </p>
                                        </div>
                                        <div className="rounded-lg bg-muted/50 p-3">
                                            <p className="text-xs text-muted-foreground">
                                                Margin (floor{' '}
                                                {
                                                    simulation.floor_margin_percent
                                                }
                                                )
                                            </p>
                                            <p
                                                className={`text-base font-semibold ${simulation.below_floor ? 'text-destructive' : 'text-emerald-700'}`}
                                            >
                                                {simulation.margin_percent !==
                                                null
                                                    ? `${simulation.margin_percent} (${simulation.margin_bps} bps)`
                                                    : '—'}
                                            </p>
                                        </div>
                                    </div>

                                    {simulation.minimum_floor_price !==
                                        null && (
                                        <p className="text-xs text-muted-foreground">
                                            Harga minimum agar memenuhi floor{' '}
                                            {simulation.channel_label}:{' '}
                                            <span className="font-semibold text-foreground">
                                                {rupiah.format(
                                                    simulation.minimum_floor_price,
                                                )}
                                            </span>
                                        </p>
                                    )}

                                    {simulation.warnings.length > 0 && (
                                        <Alert
                                            variant={
                                                simulation.below_floor
                                                    ? 'destructive'
                                                    : 'default'
                                            }
                                        >
                                            <ShieldAlert aria-hidden />
                                            <AlertTitle>
                                                {simulation.below_floor
                                                    ? 'Margin Guard: Di bawah floor'
                                                    : 'Perhatian HPP'}
                                            </AlertTitle>
                                            <AlertDescription>
                                                <ul className="list-inside list-disc space-y-1">
                                                    {simulation.warnings.map(
                                                        (warning) => (
                                                            <li key={warning}>
                                                                {warning}
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            </AlertDescription>
                                        </Alert>
                                    )}

                                    {simulation.requires_approval && (
                                        <form
                                            onSubmit={submitApproval}
                                            className="space-y-3 rounded-lg border border-destructive/40 p-3"
                                        >
                                            <p className="text-xs font-medium">
                                                Ajukan approval owner
                                                (price_below_floor)
                                            </p>
                                            <div className="grid gap-1">
                                                <Label htmlFor="approval_reason">
                                                    Alasan harga di bawah floor
                                                </Label>
                                                <Input
                                                    id="approval_reason"
                                                    value={
                                                        approvalForm.data.reason
                                                    }
                                                    onChange={(e) =>
                                                        approvalForm.setData(
                                                            'reason',
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Mis. clearance stok musim lalu"
                                                />
                                                <InputError
                                                    message={
                                                        approvalForm.errors
                                                            .reason ??
                                                        (
                                                            approvalForm.errors as Record<
                                                                string,
                                                                | string
                                                                | undefined
                                                            >
                                                        ).approval
                                                    }
                                                />
                                            </div>
                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                size="sm"
                                                disabled={
                                                    approvalForm.processing
                                                }
                                            >
                                                {approvalForm.processing
                                                    ? 'Mengajukan…'
                                                    : 'Ajukan approval price_below_floor'}
                                            </Button>
                                        </form>
                                    )}
                                </>
                            )}
                        </section>
                    </div>
                )}

                <section className="space-y-3">
                    <h2 className="font-semibold">
                        Antrean & riwayat approval price_below_floor
                    </h2>
                    {approvals.length === 0 ? (
                        <p className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                            Belum ada pengajuan approval harga di bawah floor.
                        </p>
                    ) : (
                        <div className="space-y-3">
                            {approvals.map((approval) => (
                                <ApprovalDecisionCard
                                    key={approval.id}
                                    approval={approval}
                                />
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

PricingSimulatorIndex.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
