import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import { formatRupiah } from '@/components/order/format';
import { OrderStatusBadge } from '@/components/order/order-status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import type { OrderSummary, Pagination } from '@/types/order';

type Filters = {
    status: string | null;
    from: string | null;
    to: string | null;
    q: string | null;
};

export default function AdminOrders({
    orders,
    pagination,
    filters,
    statuses,
}: {
    orders: OrderSummary[];
    pagination: Pagination;
    filters: Filters;
    statuses: { value: string; label: string }[];
}) {
    const [form, setForm] = useState({
        status: filters.status ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
        q: filters.q ?? '',
    });

    const query = (extra: Record<string, string | number> = {}) => {
        const params: Record<string, string | number> = { ...extra };

        for (const [key, value] of Object.entries(form)) {
            if (value !== '') {
                params[key] = value;
            }
        }

        return params;
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get('/admin/orders', query(), { preserveState: true });
    };

    const reset = () => {
        setForm({ status: '', from: '', to: '', q: '' });
        router.get('/admin/orders');
    };

    const goTo = (page: number) =>
        router.get('/admin/orders', query({ page }), { preserveScroll: true });

    return (
        <>
            <Head title="Pesanan" />

            <div className="space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Pesanan
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola order, fulfillment, dan verifikasi.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="grid gap-3 rounded-2xl border bg-card p-4 shadow-card sm:grid-cols-2 lg:grid-cols-5"
                >
                    <div className="space-y-1 lg:col-span-2">
                        <Label htmlFor="q">Cari</Label>
                        <Input
                            id="q"
                            placeholder="Nomor order atau nama pelanggan"
                            value={form.q}
                            onChange={(e) =>
                                setForm({ ...form, q: e.target.value })
                            }
                        />
                    </div>
                    <div className="space-y-1">
                        <Label htmlFor="status">Status</Label>
                        <select
                            id="status"
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={form.status}
                            onChange={(e) =>
                                setForm({ ...form, status: e.target.value })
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
                    <div className="space-y-1">
                        <Label htmlFor="from">Dari tanggal</Label>
                        <Input
                            id="from"
                            type="date"
                            value={form.from}
                            onChange={(e) =>
                                setForm({ ...form, from: e.target.value })
                            }
                        />
                    </div>
                    <div className="space-y-1">
                        <Label htmlFor="to">Sampai tanggal</Label>
                        <Input
                            id="to"
                            type="date"
                            value={form.to}
                            onChange={(e) =>
                                setForm({ ...form, to: e.target.value })
                            }
                        />
                    </div>
                    <div className="flex gap-2 sm:col-span-2 lg:col-span-5">
                        <Button type="submit">Terapkan filter</Button>
                        <Button type="button" variant="ghost" onClick={reset}>
                            Reset
                        </Button>
                    </div>
                </form>

                <p className="text-sm text-muted-foreground">
                    {pagination.total} pesanan
                </p>

                {orders.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Tidak ada pesanan yang cocok dengan filter.
                    </div>
                ) : (
                    <>
                        <ul className="space-y-3 lg:hidden">
                            {orders.map((order) => (
                                <li key={order.order_number}>
                                    <Link
                                        href={`/admin/orders/${order.order_number}`}
                                        className="block rounded-2xl border bg-card p-4 shadow-card"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="font-medium">
                                                    {order.order_number}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {order.customer_name} ·{' '}
                                                    {order.placed_at_display}
                                                </p>
                                            </div>
                                            <OrderStatusBadge
                                                status={order.status}
                                                label={order.status_label}
                                            />
                                        </div>
                                        <p className="mt-2 text-sm font-semibold">
                                            {formatRupiah(order.total)}
                                        </p>
                                    </Link>
                                </li>
                            ))}
                        </ul>

                        <div className="hidden overflow-x-auto rounded-2xl border bg-card shadow-card lg:block">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            No. order
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Pelanggan
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Tanggal
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Total
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Status
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {orders.map((order) => (
                                        <tr key={order.order_number}>
                                            <td className="px-4 py-3 font-medium">
                                                {order.order_number}
                                            </td>
                                            <td className="px-4 py-3">
                                                {order.customer_name}
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {order.placed_at_display}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {formatRupiah(order.total)}
                                            </td>
                                            <td className="px-4 py-3">
                                                <OrderStatusBadge
                                                    status={order.status}
                                                    label={order.status_label}
                                                />
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={`/admin/orders/${order.order_number}`}
                                                    >
                                                        Detail
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </>
                )}

                {pagination.last_page > 1 && (
                    <div className="flex items-center justify-between">
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={pagination.current_page <= 1}
                            onClick={() => goTo(pagination.current_page - 1)}
                        >
                            Sebelumnya
                        </Button>
                        <span className="text-xs text-muted-foreground">
                            Halaman {pagination.current_page} dari{' '}
                            {pagination.last_page}
                        </span>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={
                                pagination.current_page >= pagination.last_page
                            }
                            onClick={() => goTo(pagination.current_page + 1)}
                        >
                            Berikutnya
                        </Button>
                    </div>
                )}
            </div>
        </>
    );
}

AdminOrders.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
