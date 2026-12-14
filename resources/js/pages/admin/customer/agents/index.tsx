import { Head, Link, router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AgentStatusBadge } from '@/components/agent-status-badge';
import AdminLayout from '@/layouts/admin-layout';
import type { AgentApplication } from '@/types/customer';

export default function AgentsIndex({
    agents,
    filters,
    statuses,
}: {
    agents: AgentApplication[];
    filters: { status: string | null };
    statuses: { value: string; label: string }[];
}) {
    return (
        <>
            <Head title="Agen" />

            <div className="space-y-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            Agen
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Pengajuan, status, dan level agen.
                        </p>
                    </div>
                    <select
                        aria-label="Filter status"
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                        value={filters.status ?? ''}
                        onChange={(e) =>
                            router.get(
                                '/admin/agents',
                                e.target.value
                                    ? { status: e.target.value }
                                    : {},
                                { preserveState: true },
                            )
                        }
                    >
                        <option value="">Semua status</option>
                        {statuses.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
                    </select>
                </div>

                {agents.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Belum ada agen dengan status ini.
                    </div>
                ) : (
                    <ul className="divide-y rounded-2xl border bg-card shadow-card">
                        {agents.map((agent) => (
                            <li key={agent.id}>
                                <Link
                                    href={`/admin/agents/${agent.id}`}
                                    className="flex items-center justify-between gap-3 p-4 hover:bg-muted/50"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {agent.business_name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {agent.name} · {agent.city}
                                            {agent.level &&
                                                ` · ${agent.level_label} · min. ${agent.min_order_qty} pcs`}
                                        </p>
                                    </div>
                                    <AgentStatusBadge
                                        status={agent.status}
                                        label={agent.status_label}
                                    />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

AgentsIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
