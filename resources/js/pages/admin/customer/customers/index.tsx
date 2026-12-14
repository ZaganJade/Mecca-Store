import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Customer, Paginated } from '@/types/customer';

const number = new Intl.NumberFormat('id-ID');

export default function AdminCustomerIndex({
    customers,
    filters,
    roles,
}: {
    customers: Paginated<Customer>;
    filters: { q: string; role: string };
    roles: { value: string; label: string }[];
}) {
    const [search, setSearch] = useState(filters.q);
    const [role, setRole] = useState(filters.role);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const query: Record<string, string> = {};

        if (search !== '') query.q = search;
        if (role !== '') query.role = role;

        router.get('/admin/customers', query, { preserveState: true });
    };

    return (
        <>
            <Head title="Pelanggan" />

            <div className="mx-auto w-full max-w-4xl space-y-4 p-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Pelanggan
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Daftar pelanggan dan agen beserta riwayat order dan
                        catatan layanan.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-wrap items-end gap-2"
                >
                    <label className="grid flex-1 gap-1 text-sm">
                        <span className="text-muted-foreground">
                            Cari nama, email, atau telepon
                        </span>
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari pelanggan"
                        />
                    </label>
                    <label className="grid gap-1 text-sm">
                        <span className="text-muted-foreground">Peran</span>
                        <select
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                            value={role}
                            onChange={(e) => setRole(e.target.value)}
                        >
                            <option value="">Semua</option>
                            {roles.map((item) => (
                                <option key={item.value} value={item.value}>
                                    {item.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <Button type="submit" variant="secondary">
                        Cari
                    </Button>
                </form>

                {customers.data.length === 0 ? (
                    <div className="rounded-2xl border bg-card p-8 text-center shadow-card">
                        <p className="font-medium">Tidak ada pelanggan</p>
                        <p className="text-sm text-muted-foreground">
                            Coba ubah kata kunci atau filter peran.
                        </p>
                    </div>
                ) : (
                    <ul className="space-y-2">
                        {customers.data.map((customer) => (
                            <li key={customer.id}>
                                <Link
                                    href={`/admin/customers/${customer.id}`}
                                    className="block rounded-2xl border bg-card p-4 shadow-card transition hover:border-foreground/20"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {customer.name}
                                            </p>
                                            <p className="truncate text-sm text-muted-foreground">
                                                {customer.email}
                                            </p>
                                        </div>
                                        <span className="rounded-full bg-muted px-2 py-1 text-xs font-medium">
                                            {customer.role_label}
                                            {customer.status !== 'active' &&
                                                ` · ${customer.status_label}`}
                                        </span>
                                    </div>
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        {number.format(customer.orders_count)}{' '}
                                        order · terdaftar{' '}
                                        {customer.registered_at_display ?? '-'}
                                    </p>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {customers.last_page > 1 && (
                    <nav
                        className="flex flex-wrap gap-1"
                        aria-label="Halaman pelanggan"
                    >
                        {customers.links.map((link, index) =>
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
