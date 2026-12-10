import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type {
    Paginated,
    StockMovement,
    StockMovementType,
} from '@/types/inventory';

type TypeOption = { value: StockMovementType; label: string };

const number = new Intl.NumberFormat('id-ID');
const dateTime = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
});

export default function StockMovements({
    movements,
    filters,
    types,
}: {
    movements: Paginated<StockMovement>;
    filters: {
        q: string;
        type: string;
        from: string | null;
        to: string | null;
    };
    types: TypeOption[];
}) {
    const [search, setSearch] = useState(filters.q);
    const [type, setType] = useState(filters.type);
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const query: Record<string, string> = {};

        if (search !== '') query.q = search;
        if (type !== '') query.type = type;
        if (from !== '') query.from = from;
        if (to !== '') query.to = to;

        router.get('/admin/inventory/movements', query, {
            preserveState: true,
        });
    };

    return (
        <>
            <Head title="Riwayat stok" />

            <div className="space-y-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            Riwayat movement stok
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Ledger append-only. Baris tidak dapat diubah atau
                            dihapus.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/admin/inventory">Kembali ke saldo</Link>
                    </Button>
                </div>

                <form
                    onSubmit={submit}
                    className="grid gap-2 sm:grid-cols-2 lg:grid-cols-5"
                >
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Cari SKU atau produk"
                    />
                    <select
                        value={type}
                        onChange={(event) => setType(event.target.value)}
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Semua jenis</option>
                        {types.map((item) => (
                            <option key={item.value} value={item.value}>
                                {item.label}
                            </option>
                        ))}
                    </select>
                    <Input
                        type="date"
                        value={from}
                        onChange={(event) => setFrom(event.target.value)}
                    />
                    <Input
                        type="date"
                        value={to}
                        onChange={(event) => setTo(event.target.value)}
                    />
                    <Button type="submit" variant="outline">
                        Terapkan
                    </Button>
                </form>

                {movements.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Tidak ada movement yang cocok.
                    </div>
                ) : (
                    <>
                        <ul className="space-y-2 md:hidden">
                            {movements.data.map((movement) => (
                                <li
                                    key={movement.id}
                                    className="rounded-2xl border bg-card p-4 text-sm shadow-card"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <p className="font-mono font-medium">
                                                {movement.sku ?? '-'}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {movement.product_name ?? '-'}
                                            </p>
                                        </div>
                                        <span className="text-xs">
                                            {movement.type_label}
                                        </span>
                                    </div>
                                    <p className="mt-2">
                                        {number.format(movement.quantity)} →
                                        saldo{' '}
                                        {number.format(movement.balance_after)}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {movement.reason ?? '-'} ·{' '}
                                        {movement.created_at
                                            ? dateTime.format(
                                                  new Date(movement.created_at),
                                              )
                                            : '-'}
                                    </p>
                                </li>
                            ))}
                        </ul>

                        <div className="hidden overflow-hidden rounded-xl border md:block">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            Waktu
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            SKU
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Jenis
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Qty
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Saldo
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Alasan
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Aktor
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {movements.data.map((movement) => (
                                        <tr
                                            key={movement.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {movement.created_at
                                                    ? dateTime.format(
                                                          new Date(
                                                              movement.created_at,
                                                          ),
                                                      )
                                                    : '-'}
                                            </td>
                                            <td className="px-4 py-3 font-mono">
                                                {movement.sku ?? '-'}
                                            </td>
                                            <td className="px-4 py-3">
                                                {movement.type_label}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {number.format(
                                                    movement.quantity,
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {number.format(
                                                    movement.balance_after,
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                {movement.reason ?? '-'}
                                            </td>
                                            <td className="px-4 py-3">
                                                {movement.actor_name ?? '-'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="flex flex-wrap gap-1">
                            {movements.links.map((link, index) => (
                                <Button
                                    key={index}
                                    asChild={link.url !== null}
                                    size="sm"
                                    variant={
                                        link.active ? 'default' : 'outline'
                                    }
                                    disabled={link.url === null}
                                >
                                    {link.url === null ? (
                                        <span
                                            dangerouslySetInnerHTML={{
                                                __html: link.label,
                                            }}
                                        />
                                    ) : (
                                        <Link href={link.url}>
                                            <span
                                                dangerouslySetInnerHTML={{
                                                    __html: link.label,
                                                }}
                                            />
                                        </Link>
                                    )}
                                </Button>
                            ))}
                        </div>
                    </>
                )}
            </div>
        </>
    );
}
