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

type RuleData = {
    level: string;
    min_order_qty: string;
    effective_from: string;
};

function jakartaToday(): string {
    return new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
}

function initialRules(agent: AgentApplication, levels: AgentLevel[]): RuleData {
    const level = levels.find((l) => l.code === agent.level) ?? levels[0];

    return {
        level: level?.code ?? '',
        min_order_qty: String(
            agent.min_order_qty ?? level?.min_order_qty ?? '',
        ),
        effective_from: agent.effective_from ?? jakartaToday(),
    };
}

function RuleFields({
    data,
    levels,
    errors,
    onChange,
}: {
    data: RuleData;
    levels: AgentLevel[];
    errors: Record<string, string | undefined>;
    onChange: (next: RuleData) => void;
}) {
    return (
        <>
            <div className="grid gap-1.5">
                <Label htmlFor="level">Level</Label>
                <select
                    id="level"
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                    value={data.level}
                    onChange={(e) => {
                        const level = levels.find(
                            (l) => l.code === e.target.value,
                        );
                        onChange({
                            ...data,
                            level: e.target.value,
                            min_order_qty: String(
                                level?.min_order_qty ?? data.min_order_qty,
                            ),
                        });
                    }}
                >
                    {levels.map((l) => (
                        <option key={l.code} value={l.code}>
                            {l.label}
                        </option>
                    ))}
                </select>
                <InputError message={errors.level} />
            </div>
            <div className="grid grid-cols-2 gap-3">
                <div className="grid gap-1.5">
                    <Label htmlFor="min_order_qty">Minimum order (pcs)</Label>
                    <Input
                        id="min_order_qty"
                        inputMode="numeric"
                        value={data.min_order_qty}
                        onChange={(e) =>
                            onChange({ ...data, min_order_qty: e.target.value })
                        }
                    />
                    <InputError message={errors.min_order_qty} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor="effective_from">Berlaku mulai</Label>
                    <Input
                        id="effective_from"
                        type="date"
                        value={data.effective_from}
                        onChange={(e) =>
                            onChange({
                                ...data,
                                effective_from: e.target.value,
                            })
                        }
                    />
                    <InputError message={errors.effective_from} />
                </div>
            </div>
        </>
    );
}

/** Dibuat ulang (key) setiap status berubah agar pilihan status tidak basi. */
function DecisionForm({
    agent,
    levels,
}: {
    agent: AgentApplication;
    levels: AgentLevel[];
}) {
    const form = useForm({
        status: agent.allowed_next[0]?.value ?? '',
        reason: '',
        ...initialRules(agent, levels),
    });
    const errors = form.errors as Record<string, string | undefined>;
    const needsRules = form.data.status === 'active';
    const needsReason = ['rejected', 'suspended'].includes(form.data.status);
    const nextLabel = agent.allowed_next.find(
        (s) => s.value === form.data.status,
    )?.label;

    const submit = (event: FormEvent) => {
        event.preventDefault();

        // AKS-02: konfirmasi menampilkan objek dan dampak; reason tetap divalidasi server.
        const impact = needsRules
            ? 'Agen mendapat harga agen dan wajib memenuhi minimum order.'
            : 'Agen kembali memakai harga retail.';

        if (
            !window.confirm(
                `Ubah status ${agent.business_name} menjadi ${nextLabel}?\n${impact}`,
            )
        ) {
            return;
        }

        form.post(`/admin/agents/${agent.id}/status`, { preserveScroll: true });
    };

    return (
        <form
            onSubmit={submit}
            className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
        >
            <h2 className="font-semibold">Keputusan owner</h2>
            <div className="grid gap-1.5">
                <Label htmlFor="status">Ubah status ke</Label>
                <select
                    id="status"
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                    value={form.data.status}
                    onChange={(e) =>
                        form.setData(
                            'status',
                            e.target.value as AgentApplication['status'],
                        )
                    }
                >
                    {agent.allowed_next.map((s) => (
                        <option key={s.value} value={s.value}>
                            {s.label}
                        </option>
                    ))}
                </select>
            </div>

            {needsRules && (
                <RuleFields
                    data={form.data}
                    levels={levels}
                    errors={errors}
                    onChange={(next) => form.setData({ ...form.data, ...next })}
                />
            )}

            {!needsRules && (
                <div className="grid gap-1.5">
                    <Label htmlFor="reason">
                        Alasan
                        {needsReason ? '' : ' (opsional)'}
                    </Label>
                    <Input
                        id="reason"
                        value={form.data.reason}
                        required={needsReason}
                        onChange={(e) => form.setData('reason', e.target.value)}
                    />
                    <InputError message={errors.reason} />
                </div>
            )}

            <InputError message={errors.decision} />
            <Button type="submit" disabled={form.processing}>
                Simpan keputusan
            </Button>
        </form>
    );
}

/** Ubah level, minimum order, atau tanggal efektif agen active (AC-11.4, AKS-02). */
function RulesForm({
    agent,
    levels,
}: {
    agent: AgentApplication;
    levels: AgentLevel[];
}) {
    const form = useForm(initialRules(agent, levels));
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (
            !window.confirm(
                `Ubah aturan agen ${agent.business_name}?\nHarga dan minimum order baru berlaku untuk order berikutnya; order lama tetap memakai snapshot.`,
            )
        ) {
            return;
        }

        form.put(`/admin/agents/${agent.id}/rules`, { preserveScroll: true });
    };

    return (
        <form
            onSubmit={submit}
            className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
        >
            <h2 className="font-semibold">Aturan agen</h2>
            <RuleFields
                data={form.data}
                levels={levels}
                errors={errors}
                onChange={(next) => form.setData(next)}
            />
            <InputError message={errors.decision} />
            <Button type="submit" variant="outline" disabled={form.processing}>
                Simpan aturan
            </Button>
        </form>
    );
}

export default function AgentShow({
    agent,
    levels,
    can_decide,
}: {
    agent: AgentApplication;
    levels: AgentLevel[];
    can_decide: boolean;
}) {
    const history = agent.status_history ?? [];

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
                                Level <strong>{agent.level_label}</strong> ·
                                min. {agent.min_order_qty} pcs · berlaku{' '}
                                {agent.effective_from_display}
                            </p>
                        )}
                        {agent.status_reason && (
                            <p className="text-muted-foreground">
                                Catatan: {agent.status_reason}
                            </p>
                        )}
                    </section>

                    {can_decide ? (
                        <div className="space-y-4">
                            {agent.allowed_next.length > 0 && (
                                <DecisionForm
                                    key={agent.status}
                                    agent={agent}
                                    levels={levels}
                                />
                            )}
                            {agent.status === 'active' && (
                                <RulesForm
                                    key={`${agent.level}-${agent.min_order_qty}-${agent.effective_from}`}
                                    agent={agent}
                                    levels={levels}
                                />
                            )}
                        </div>
                    ) : (
                        <p className="rounded-2xl border border-dashed p-4 text-sm text-muted-foreground">
                            Admin dapat memeriksa data agen. Status, level, dan
                            aturan agen ditetapkan oleh owner.
                        </p>
                    )}
                </div>

                <section
                    aria-label="Riwayat status"
                    className="rounded-2xl border bg-card p-4 text-sm shadow-card"
                >
                    <h2 className="mb-3 font-semibold">Riwayat status</h2>
                    {history.length === 0 ? (
                        <p className="text-muted-foreground">
                            Belum ada riwayat status.
                        </p>
                    ) : (
                        <ol className="space-y-3 border-l pl-4">
                            {history.map((entry) => (
                                <li key={entry.id} className="space-y-0.5">
                                    <p className="font-medium">
                                        {entry.from_label
                                            ? `${entry.from_label} → `
                                            : ''}
                                        {entry.to_label}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {entry.at_display} WIB ·{' '}
                                        {entry.actor_name}
                                    </p>
                                    {entry.reason && (
                                        <p className="text-xs">
                                            Alasan: {entry.reason}
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ol>
                    )}
                </section>
            </div>
        </>
    );
}

AgentShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
