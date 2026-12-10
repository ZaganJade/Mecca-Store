import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { ActivityLogEntry, Paginated } from '@/types/administration';

const dateTime = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
});

const roleTones: Record<string, string> = {
    owner: 'bg-emerald-100 text-emerald-900',
    admin: 'bg-sky-100 text-sky-900',
    agent: 'bg-amber-100 text-amber-900',
    customer: 'bg-muted text-muted-foreground',
};

function StateDiff({
    before,
    after,
}: {
    before: Record<string, unknown> | null;
    after: Record<string, unknown> | null;
}) {
    if (before === null && after === null) {
        return null;
    }

    return (
        <dl className="mt-2 grid gap-1 text-xs sm:grid-cols-2">
            {before !== null && (
                <div>
                    <dt className="text-muted-foreground">Sebelum</dt>
                    <dd>
                        <pre className="overflow-x-auto rounded bg-muted/50 p-2">
                            {JSON.stringify(before, null, 2)}
                        </pre>
                    </dd>
                </div>
            )}
            {after !== null && (
                <div>
                    <dt className="text-muted-foreground">Sesudah</dt>
                    <dd>
                        <pre className="overflow-x-auto rounded bg-muted/50 p-2">
                            {JSON.stringify(after, null, 2)}
                        </pre>
                    </dd>
                </div>
            )}
        </dl>
    );
}

export default function ActivityLogIndex({
    logs,
    filters,
    objectTypes,
    actions,
    users,
}: {
    logs: Paginated<ActivityLogEntry>;
    filters: {
        object_type: string;
        object_id: string;
        user_id: number | null;
        action: string;
        from: string | null;
        to: string | null;
    };
    objectTypes: string[];
    actions: string[];
    users: { id: number; name: string }[];
}) {
    const [objectType, setObjectType] = useState(filters.object_type);
    const [objectId, setObjectId] = useState(filters.object_id);
    const [userId, setUserId] = useState(
        filters.user_id === null ? '' : String(filters.user_id),
    );
    const [action, setAction] = useState(filters.action);
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const query: Record<string, string> = {};

        if (objectType !== '') query.object_type = objectType;
        if (objectId !== '') query.object_id = objectId;
        if (userId !== '') query.user_id = userId;
        if (action !== '') query.action = action;
        if (from !== '') query.from = from;
        if (to !== '') query.to = to;

        router.get('/admin/activity-log', query, { preserveState: true });
    };

    const reset = () => {
        setObjectType('');
        setObjectId('');
        setUserId('');
        setAction('');
        setFrom('');
        setTo('');
        router.get('/admin/activity-log');
    };

    return (
        <>
            <Head title="Activity log" />

            <div className="mx-auto w-full max-w-4xl space-y-4 p-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Activity log
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Jejak perubahan kritis: produk, harga, order, inventory,
                        konfigurasi, dan permission. Log tidak bisa diubah.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="grid gap-2 rounded-2xl border bg-card p-4 shadow-card sm:grid-cols-2"
                >
                    <label className="grid gap-1 text-sm">
                        <span className="text-muted-foreground">Objek</span>
                        <select
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                            value={objectType}
                            onChange={(e) => setObjectType(e.target.value)}
                        >
                            <option value="">Semua objek</option>
                            {objectTypes.map((item) => (
                                <option key={item} value={item}>
                                    {item}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="grid gap-1 text-sm">
                        <span className="text-muted-foreground">ID objek</span>
                        <Input
                            value={objectId}
                            onChange={(e) => setObjectId(e.target.value)}
                            placeholder="Misal: 12"
                        />
                    </label>

                    <label className="grid gap-1 text-sm">
                        <span className="text-muted-foreground">Pengguna</span>
                        <select
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                            value={userId}
                            onChange={(e) => setUserId(e.target.value)}
                        >
                            <option value="">Semua pengguna</option>
                            {users.map((user) => (
                                <option key={user.id} value={user.id}>
                                    {user.name}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="grid gap-1 text-sm">
                        <span className="text-muted-foreground">Aksi</span>
                        <select
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                            value={action}
                            onChange={(e) => setAction(e.target.value)}
                        >
                            <option value="">Semua aksi</option>
                            {actions.map((item) => (
                                <option key={item} value={item}>
                                    {item}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="grid gap-1 text-sm">
                        <span className="text-muted-foreground">Dari</span>
                        <Input
                            type="date"
                            value={from}
                            onChange={(e) => setFrom(e.target.value)}
                        />
                    </label>

                    <label className="grid gap-1 text-sm">
                        <span className="text-muted-foreground">Sampai</span>
                        <Input
                            type="date"
                            value={to}
                            onChange={(e) => setTo(e.target.value)}
                        />
                    </label>

                    <div className="flex gap-2 sm:col-span-2">
                        <Button type="submit">Terapkan filter</Button>
                        <Button type="button" variant="ghost" onClick={reset}>
                            Reset
                        </Button>
                    </div>
                </form>

                {logs.data.length === 0 ? (
                    <div className="rounded-2xl border bg-card p-8 text-center shadow-card">
                        <p className="font-medium">Tidak ada catatan</p>
                        <p className="text-sm text-muted-foreground">
                            Belum ada perubahan yang cocok dengan filter ini.
                        </p>
                    </div>
                ) : (
                    <ul className="space-y-2">
                        {logs.data.map((entry) => (
                            <li
                                key={entry.id}
                                className="rounded-2xl border bg-card p-4 text-sm shadow-card"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <p className="min-w-0 font-medium">
                                        {entry.action}
                                    </p>
                                    <span
                                        className={`rounded-full px-2 py-1 text-xs font-medium ${roleTones[entry.actor_role ?? ''] ?? 'bg-muted text-muted-foreground'}`}
                                    >
                                        {entry.actor_name ?? 'Sistem'}
                                        {entry.actor_role
                                            ? ` · ${entry.actor_role}`
                                            : ''}
                                    </span>
                                </div>

                                <p className="mt-1 text-muted-foreground">
                                    {entry.object_type}
                                    {entry.object_id
                                        ? ` #${entry.object_id}`
                                        : ''}
                                    {' · '}
                                    {entry.created_at
                                        ? dateTime.format(
                                              new Date(entry.created_at),
                                          )
                                        : '-'}
                                    {entry.ip_address_masked
                                        ? ` · IP ${entry.ip_address_masked}`
                                        : ''}
                                </p>

                                {entry.reason && (
                                    <p className="mt-1">
                                        <span className="text-muted-foreground">
                                            Alasan:{' '}
                                        </span>
                                        {entry.reason}
                                    </p>
                                )}

                                <StateDiff
                                    before={entry.before_state}
                                    after={entry.after_state}
                                />
                            </li>
                        ))}
                    </ul>
                )}

                {logs.last_page > 1 && (
                    <nav
                        className="flex flex-wrap gap-1"
                        aria-label="Halaman activity log"
                    >
                        {logs.links.map((link, index) =>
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
