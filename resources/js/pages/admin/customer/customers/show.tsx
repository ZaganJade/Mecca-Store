import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Customer, CustomerServiceNote, Paginated } from '@/types/customer';

const rupiah = new Intl.NumberFormat('id-ID');

type OrderRow = {
    order_number: string;
    status: string;
    status_label: string;
    total: number;
    items_count: number | null;
    placed_at_display: string | null;
};

export default function AdminCustomerShow({
    customer,
    orders,
    notes,
}: {
    customer: Customer;
    orders: OrderRow[];
    notes: Paginated<CustomerServiceNote>;
}) {
    const form = useForm({ note: '', order_number: '' });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/admin/customers/${customer.id}/notes`, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <>
            <Head title={customer.name} />

            <div className="mx-auto w-full max-w-3xl space-y-4 p-4">
                <div>
                    <Link
                        href="/admin/customers"
                        className="text-sm text-muted-foreground underline"
                    >
                        Kembali ke daftar pelanggan
                    </Link>
                    <h1 className="text-xl font-semibold">{customer.name}</h1>
                    <p className="text-sm text-muted-foreground">
                        {customer.email}
                        {customer.phone ? ` · ${customer.phone}` : ''} ·{' '}
                        {customer.role_label}
                    </p>
                </div>

                <section className="space-y-2">
                    <h2 className="font-medium">Riwayat order</h2>

                    {orders.length === 0 ? (
                        <div className="rounded-xl border bg-card p-6 text-center">
                            <p className="font-medium">Belum ada order</p>
                            <p className="text-sm text-muted-foreground">
                                Pelanggan ini belum pernah menyelesaikan
                                checkout.
                            </p>
                        </div>
                    ) : (
                        <ul className="space-y-2">
                            {orders.map((order) => (
                                <li
                                    key={order.order_number}
                                    className="rounded-xl border bg-card p-3 text-sm"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <p className="font-medium">
                                            {order.order_number}
                                        </p>
                                        <span className="rounded-full bg-muted px-2 py-1 text-xs font-medium">
                                            {order.status_label}
                                        </span>
                                    </div>
                                    <p className="text-muted-foreground">
                                        {order.items_count ?? 0} item · Rp
                                        {rupiah.format(order.total)} ·{' '}
                                        {order.placed_at_display ?? '-'}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="space-y-2">
                    <h2 className="font-medium">Catatan layanan</h2>

                    <form
                        onSubmit={submit}
                        className="space-y-3 rounded-xl border bg-card p-4"
                    >
                        <div className="grid gap-1.5">
                            <Label htmlFor="note">Catatan baru</Label>
                            <Input
                                id="note"
                                value={form.data.note}
                                onChange={(e) =>
                                    form.setData('note', e.target.value)
                                }
                                placeholder="Misal: pelanggan minta ganti ukuran"
                            />
                            {errors.note && (
                                <p className="text-sm text-destructive">
                                    {errors.note}
                                </p>
                            )}
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="order_number">
                                Terkait order (opsional)
                            </Label>
                            <Input
                                id="order_number"
                                value={form.data.order_number}
                                onChange={(e) =>
                                    form.setData('order_number', e.target.value)
                                }
                                placeholder="Nomor order pelanggan ini"
                            />
                            {errors.order_number && (
                                <p className="text-sm text-destructive">
                                    {errors.order_number}
                                </p>
                            )}
                        </div>
                        <Button type="submit" disabled={form.processing}>
                            Simpan catatan
                        </Button>
                    </form>

                    {notes.data.length === 0 ? (
                        <div className="rounded-xl border bg-card p-6 text-center">
                            <p className="text-sm text-muted-foreground">
                                Belum ada catatan layanan.
                            </p>
                        </div>
                    ) : (
                        <ul className="space-y-2">
                            {notes.data.map((note) => (
                                <li
                                    key={note.id}
                                    className="rounded-xl border bg-card p-3 text-sm"
                                >
                                    <p>{note.note}</p>
                                    <p className="mt-1 text-muted-foreground">
                                        {note.author_name ?? 'Sistem'} ·{' '}
                                        {note.created_at_display ?? '-'}
                                        {note.order_number
                                            ? ` · ${note.order_number}`
                                            : ''}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                    {notes.last_page > 1 && (
                        <nav
                            aria-label="Halaman catatan layanan"
                            className="flex flex-wrap items-center gap-3 text-sm"
                        >
                            <span>
                                Halaman {notes.current_page} dari {notes.last_page}
                            </span>
                            {notes.current_page > 1 && (
                                <Link
                                    href={`/admin/customers/${customer.id}?notes_page=${notes.current_page - 1}`}
                                    preserveScroll
                                    className="underline"
                                >
                                    Sebelumnya
                                </Link>
                            )}
                            {notes.current_page < notes.last_page && (
                                <Link
                                    href={`/admin/customers/${customer.id}?notes_page=${notes.current_page + 1}`}
                                    preserveScroll
                                    className="underline"
                                >
                                    Berikutnya
                                </Link>
                            )}
                        </nav>
                    )}
                </section>
            </div>
        </>
    );
}
