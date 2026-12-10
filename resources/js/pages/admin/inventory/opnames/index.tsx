import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type {
    Paginated,
    StockOpnameStatus,
    StockOpnameStatusOption,
    StockOpnameSummary,
} from '@/types/inventory';

const number = new Intl.NumberFormat('id-ID');
const rupiah = new Intl.NumberFormat('id-ID');

const statusTones: Record<StockOpnameStatus, string> = {
    draft: 'bg-muted text-muted-foreground',
    submitted: 'bg-sky-100 text-sky-900',
    pending_approval: 'bg-amber-100 text-amber-900',
    applied: 'bg-emerald-100 text-emerald-900',
    rejected: 'bg-destructive/10 text-destructive',
    cancelled: 'bg-muted text-muted-foreground',
};

export default function StockOpnameIndex({
    opnames,
    filters,
    statuses,
}: {
    opnames: Paginated<StockOpnameSummary>;
    filters: { status: string };
    statuses: StockOpnameStatusOption[];
}) {
    return (
        <>
            <Head title="Stock opname" />

            <div className="mx-auto w-full max-w-4xl space-y-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            Stock opname
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Hitung fisik stok, ajukan selisih, lalu owner
                            memutuskan. Saldo hanya berubah setelah opname
                            diterapkan.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/inventory/opnames/create">
                            Buat opname
                        </Link>
                    </Button>
                </div>

                <form method="get" className="flex flex-wrap items-end gap-2">
                    <label className="grid gap-1 text-sm">
                        <span className="text-muted-foreground">Status</span>
                        <select
                            name="status"
                            defaultValue={filters.status}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">Semua status</option>
                            {statuses.map((status) => (
                                <option key={status.value} value={status.value}>
                                    {status.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <Button type="submit" variant="secondary">
                        Terapkan
                    </Button>
                </form>

                {opnames.data.length === 0 ? (
                    <div className="rounded-2xl border bg-card p-8 text-center shadow-card">
                        <p className="font-medium">Belum ada opname</p>
                        <p className="text-sm text-muted-foreground">
                            Mulai dengan membuat opname dan mengisi stok fisik.
                        </p>
                    </div>
                ) : (
                    <ul className="space-y-2">
                        {opnames.data.map((opname) => (
                            <li key={opname.id}>
                                <Link
                                    href={`/admin/inventory/opnames/${opname.id}`}
                                    className="block rounded-2xl border bg-card p-4 shadow-card transition hover:border-foreground/20"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p className="font-medium">
                                                {opname.code}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {opname.lines_count} SKU ·
                                                dibuat{' '}
                                                {opname.created_at_display ??
                                                    '-'}
                                            </p>
                                        </div>
                                        <span
                                            className={`rounded-full px-2 py-1 text-xs font-medium ${statusTones[opname.status]}`}
                                        >
                                            {opname.status_label}
                                        </span>
                                    </div>
                                    <div className="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm">
                                        <span>
                                            Total selisih:{' '}
                                            <strong>
                                                {number.format(
                                                    opname.variance_total,
                                                )}
                                            </strong>{' '}
                                            pcs
                                        </span>
                                        <span className="text-muted-foreground">
                                            Nilai: Rp
                                            {rupiah.format(
                                                opname.variance_value_total,
                                            )}
                                        </span>
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {opnames.total > opnames.data.length && (
                    <nav
                        className="flex flex-wrap gap-1"
                        aria-label="Halaman opname"
                    >
                        {opnames.links.map((link, index) =>
                            link.url === null ? (
                                <span
                                    key={index}
                                    className="rounded-md border px-3 py-1 text-sm text-muted-foreground"
                                >
                                    {link.label.replace(/&[a-z]+;/g, '')}
                                </span>
                            ) : (
                                <Link
                                    key={index}
                                    href={link.url}
                                    className={`rounded-md border px-3 py-1 text-sm ${
                                        link.active
                                            ? 'bg-primary text-primary-foreground'
                                            : ''
                                    }`}
                                >
                                    {link.label.replace(/&[a-z]+;/g, '')}
                                </Link>
                            ),
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}
