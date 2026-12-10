import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { StockBalance } from '@/types/inventory';

const number = new Intl.NumberFormat('id-ID');

export default function InventoryIndex({
    balances,
    filters,
}: {
    balances: StockBalance[];
    filters: { q: string };
}) {
    const [search, setSearch] = useState(filters.q);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        router.get('/admin/inventory', search === '' ? {} : { q: search }, {
            preserveState: true,
        });
    };

    return (
        <>
            <Head title="Stok" />

            <div className="space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Stok per SKU
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        available = on hand − reserved. Nilai tidak pernah
                        negatif.
                    </p>
                    <div className="mt-2 flex flex-wrap gap-2">
                        <Button asChild variant="outline">
                            <Link href="/admin/inventory/movements">
                                Riwayat movement
                            </Link>
                        </Button>
                        <Button asChild variant="outline">
                            <Link href="/admin/inventory/low-stock">
                                Stok menipis
                            </Link>
                        </Button>
                    </div>
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-2 sm:flex-row"
                >
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Cari SKU atau nama produk"
                        className="sm:max-w-sm"
                    />
                    <Button type="submit" variant="outline">
                        Cari
                    </Button>
                </form>

                {balances.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Tidak ada saldo stok yang cocok.
                    </div>
                ) : (
                    <>
                        <ul className="space-y-2 md:hidden">
                            {balances.map((balance) => (
                                <li
                                    key={balance.id}
                                    className="rounded-2xl border bg-card p-4 shadow-card"
                                >
                                    <p className="font-mono text-sm font-medium">
                                        {balance.sku ?? '-'}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {balance.product_name ?? '-'}
                                    </p>
                                    <dl className="mt-2 grid grid-cols-3 gap-2 text-xs">
                                        <div>
                                            <dt className="text-muted-foreground">
                                                On hand
                                            </dt>
                                            <dd className="font-medium">
                                                {number.format(balance.on_hand)}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Reserved
                                            </dt>
                                            <dd className="font-medium">
                                                {number.format(
                                                    balance.reserved,
                                                )}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Available
                                            </dt>
                                            <dd className="font-medium">
                                                {number.format(
                                                    balance.available,
                                                )}
                                            </dd>
                                        </div>
                                    </dl>
                                </li>
                            ))}
                        </ul>

                        <div className="hidden overflow-hidden rounded-xl border md:block">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            SKU
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Produk
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            On hand
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Reserved
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Available
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {balances.map((balance) => (
                                        <tr
                                            key={balance.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-3 font-mono">
                                                {balance.sku ?? '-'}
                                            </td>
                                            <td className="px-4 py-3">
                                                {balance.product_name ?? '-'}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {number.format(balance.on_hand)}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {number.format(
                                                    balance.reserved,
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right font-medium">
                                                {number.format(
                                                    balance.available,
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </>
                )}
            </div>
        </>
    );
}
