import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { AgentStatusBadge } from '@/components/agent-status-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import type { AgentApplication, AgentLevel } from '@/types/customer';

export default function AgentShow({
    agent,
    levels,
    can_decide,
}: {
    agent: AgentApplication;
    levels: AgentLevel[];
    can_decide: boolean;
}) {
    const today = new Date().toLocaleDateString('en-CA', {
        timeZone: 'Asia/Jakarta',
    });
    const firstLevel = levels[0];
    const form = useForm({
        status: agent.allowed_next[0]?.value ?? '',
        reason: '',
        level: agent.level ?? firstLevel?.code ?? '',
        min_order_qty: String(
            agent.min_order_qty ?? firstLevel?.min_order_qty ?? '',
        ),
        effective_from: agent.effective_from ?? today,
    });
    const errors = form.errors as Record<string, string | undefined>;
    const needsRules = form.data.status === 'active';
    const needsReason = ['rejected', 'suspended'].includes(form.data.status);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/admin/agents/${agent.id}/status`, { preserveScroll: true });
    };

    const chooseLevel = (code: string) => {
        const level = levels.find((l) => l.code === code);
        form.setData({
            ...form.data,
            level: code,
            min_order_qty: String(
                level?.min_order_qty ?? form.data.min_order_qty,
            ),
        });
    };

    return (
        <>
            <Head title={`Agen ${agent.business_name}`} />

            <div className="space-y-4">
                <Link
                    href="/admin/agents"
                    className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    Semua agen
                </Link>

                <div className="flex items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            {agent.business_name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Diajukan {agent.applied_at_display}
                        </p>
                    </div>
                    <AgentStatusBadge
                        status={agent.status}
                        label={agent.status_label}
                    />
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <section className="space-y-1 rounded-2xl border bg-card p-4 text-sm shadow-card">
                        <h2 className="mb-2 font-semibold">Data agen</h2>
                        <p>
                            {agent.name} · {agent.email}
                        </p>
                        <p>{agent.phone}</p>
                        <p>{agent.city}</p>
                        {agent.sales_channel && (
                            <p className="text-muted-foreground">
                                Kanal: {agent.sales_channel}
                            </p>
                        )}
                        {agent.level && (
                            <p className="pt-2">
                                Level <strong>{agent.level}</strong> · min.{' '}
                                {agent.min_order_qty} pcs · berlaku{' '}
                                {agent.effective_from}
                            </p>
                        )}
                        {agent.status_reason && (
                            <p className="text-muted-foreground">
                                Catatan: {agent.status_reason}
                            </p>
                        )}
                    </section>

                    {can_decide ? (
                        agent.allowed_next.length > 0 && (
                            <form
                                onSubmit={submit}
                                className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                            >
                                <h2 className="font-semibold">
                                    Keputusan owner
                                </h2>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="status">
                                        Ubah status ke
                                    </Label>
                                    <select
                                        id="status"
                                        className="h-9 rounded-md border bg-background px-3 text-sm"
                                        value={form.data.status}
                                        onChange={(e) =>
                                            form.setData(
                                                'status',
                                                e.target
                                                    .value as AgentApplication['status'],
                                            )
                                        }
                                    >
                                        {agent.allowed_next.map((s) => (
                                            <option
                                                key={s.value}
                                                value={s.value}
                                            >
                                                {s.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                {needsRules && (
                                    <>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="level">Level</Label>
                                            <select
                                                id="level"
                                                className="h-9 rounded-md border bg-background px-3 text-sm"
                                                value={form.data.level}
                                                onChange={(e) =>
                                                    chooseLevel(e.target.value)
                                                }
                                            >
                                                {levels.map((l) => (
                                                    <option
                                                        key={l.code}
                                                        value={l.code}
                                                    >
                                                        {l.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError
                                                message={errors.level}
                                            />
                                        </div>
                                        <div className="grid grid-cols-2 gap-3">
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="min_order_qty">
                                                    Minimum order (pcs)
                                                </Label>
                                                <Input
                                                    id="min_order_qty"
                                                    inputMode="numeric"
                                                    value={
                                                        form.data.min_order_qty
                                                    }
                                                    onChange={(e) =>
                                                        form.setData(
                                                            'min_order_qty',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.min_order_qty
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="effective_from">
                                                    Berlaku mulai
                                                </Label>
                                                <Input
                                                    id="effective_from"
                                                    type="date"
                                                    value={
                                                        form.data.effective_from
                                                    }
                                                    onChange={(e) =>
                                                        form.setData(
                                                            'effective_from',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.effective_from
                                                    }
                                                />
                                            </div>
                                        </div>
                                    </>
                                )}

                                {(needsReason || !needsRules) && (
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="reason">
                                            Alasan
                                            {needsReason ? '' : ' (opsional)'}
                                        </Label>
                                        <Input
                                            id="reason"
                                            value={form.data.reason}
                                            onChange={(e) =>
                                                form.setData(
                                                    'reason',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <InputError message={errors.reason} />
                                    </div>
                                )}

                                <InputError message={errors.decision} />
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    Simpan keputusan
                                </Button>
                            </form>
                        )
                    ) : (
                        <p className="rounded-2xl border border-dashed p-4 text-sm text-muted-foreground">
                            Admin dapat memeriksa data agen. Status, level, dan
                            aturan agen ditetapkan oleh owner.
                        </p>
                    )}
                </div>
            </div>
        </>
    );
}

AgentShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
