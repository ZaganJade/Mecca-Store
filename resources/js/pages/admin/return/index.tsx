import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Label } from '@/components/ui/label';
import type { ReturnList } from '@/types/returns';

export default function ReturnReviews({
    returns,
    filters,
    statuses,
}: {
    returns: ReturnList;
    filters: { status: string };
    statuses: { value: string; label: string }[];
}) {
    const [loading, setLoading] = useState(false);
    return (
        <>
            <Head title="Review retur" />
            <div className="mx-auto max-w-3xl space-y-4">
                <h1 className="text-3xl font-medium">Review retur</h1>
                <div className="grid gap-2">
                    <Label htmlFor="return-status">Filter status</Label>
                    <select
                        id="return-status"
                        className="min-h-11 w-full rounded-md border bg-background px-3"
                        value={filters.status}
                        disabled={loading}
                        onChange={(event) =>
                            router.get(
                                '/admin/returns',
                                { status: event.target.value },
                                {
                                    preserveState: true,
                                    onStart: () => setLoading(true),
                                    onFinish: () => setLoading(false),
                                },
                            )
                        }
                    >
                        <option value="">Semua status</option>
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </select>
                </div>
                {loading && <p role="status">Memuat retur…</p>}
                {returns.data.length === 0 && (
                    <p className="rounded-2xl border border-dashed p-6 text-sm">
                        Belum ada retur dengan filter ini.
                    </p>
                )}
                <div className="space-y-3">
                    {returns.data.map((item) => (
                        <Link
                            key={item.return_number}
                            href={`/admin/returns/${item.return_number}`}
                            className="block space-y-2 rounded-2xl border bg-card p-4 shadow-card"
                        >
                            <h2 className="font-medium break-words">
                                {item.return_number}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                {item.status_label}
                            </p>
                        </Link>
                    ))}
                </div>
                <nav aria-label="Halaman retur" className="flex gap-4 text-sm">
                    {returns.prev_page_url && (
                        <Link href={returns.prev_page_url}>Sebelumnya</Link>
                    )}
                    {returns.next_page_url && (
                        <Link href={returns.next_page_url}>Berikutnya</Link>
                    )}
                </nav>
            </div>
        </>
    );
}
